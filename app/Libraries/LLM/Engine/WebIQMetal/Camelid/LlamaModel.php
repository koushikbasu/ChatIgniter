<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use InvalidArgumentException;

final class LlamaModel implements LanguageModel
{
    public readonly ModelConfig $config;
    public readonly WeightLayout $layout;

    private MetalBuffer $weights;
    private MetalBuffer $x;
    private MetalBuffer $xb;
    private MetalBuffer $xb2;
    private MetalBuffer $hidden;
    private MetalBuffer $hidden2;
    private MetalBuffer $query;
    private MetalBuffer $keyCache;
    private MetalBuffer $valueCache;
    private MetalBuffer $attention;
    private MetalBuffer $logits;

    public function __construct(
        private readonly MetalBackend $metal,
        Checkpoint $checkpoint,
    ) {
        $this->config = $checkpoint->config;
        $this->layout = $checkpoint->layout;

        $floatBytes = static fn (int $count): int => $count * 4;
        $weightBytes = $checkpoint->takeWeights();
        $this->weights = $metal->buffer(
            $this->layout->expectedByteLength,
            $weightBytes,
        );
        unset($weightBytes);
        $this->x = $metal->buffer($floatBytes($this->config->dimension));
        $this->xb = $metal->buffer($floatBytes($this->config->dimension));
        $this->xb2 = $metal->buffer($floatBytes($this->config->dimension));
        $this->hidden = $metal->buffer(
            $floatBytes($this->config->hiddenDimension),
        );
        $this->hidden2 = $metal->buffer(
            $floatBytes($this->config->hiddenDimension),
        );
        $this->query = $metal->buffer($floatBytes($this->config->dimension));
        $this->keyCache = $metal->buffer($floatBytes(
            $this->config->layers
            * $this->config->sequenceLength
            * $this->config->kvDimension,
        ));
        $this->valueCache = $metal->buffer($floatBytes(
            $this->config->layers
            * $this->config->sequenceLength
            * $this->config->kvDimension,
        ));
        $this->attention = $metal->buffer($floatBytes(
            $this->config->heads * $this->config->sequenceLength,
        ));
        $this->logits = $metal->buffer(
            $floatBytes($this->config->vocabularySize),
        );
    }

    public function config(): ModelConfig
    {
        return $this->config;
    }

    /** @return list<float> */
    public function forward(int $token, int $position): array
    {
        if ($token < 0 || $token >= $this->config->vocabularySize) {
            throw new InvalidArgumentException("Token is out of range: {$token}");
        }
        if ($position < 0 || $position >= $this->config->sequenceLength) {
            throw new InvalidArgumentException(
                "Position exceeds the context window: {$position}",
            );
        }

        $p = $this->config;
        $command = $this->metal->command();
        $embeddingOffset = $this->layout->tokenEmbedding
            + $token * $p->dimension * 4;
        $command->dispatch(
            'copy_vector',
            [[$this->weights, $embeddingOffset], [$this->x, 0]],
            [$p->dimension],
            $p->dimension,
        );

        for ($layer = 0; $layer < $p->layers; $layer++) {
            $cacheLayerOffset = $layer
                * $p->sequenceLength
                * $p->kvDimension
                * 4;
            $cachePositionOffset = $cacheLayerOffset
                + $position * $p->kvDimension * 4;

            $command->dispatch(
                'rmsnorm',
                [
                    [$this->x, 0],
                    [$this->weights, $this->layout->rmsAttentionLayer($layer)],
                    [$this->xb, 0],
                ],
                [$p->dimension, self::floatBits($p->rmsNormEpsilon)],
                256,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->queryLayer($layer)],
                    [$this->xb, 0],
                    [$this->query, 0],
                ],
                [$p->dimension, $p->dimension],
                $p->dimension,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->keyLayer($layer)],
                    [$this->xb, 0],
                    [$this->keyCache, $cachePositionOffset],
                ],
                [$p->dimension, $p->kvDimension],
                $p->kvDimension,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->valueLayer($layer)],
                    [$this->xb, 0],
                    [$this->valueCache, $cachePositionOffset],
                ],
                [$p->dimension, $p->kvDimension],
                $p->kvDimension,
            );
            $command->dispatch(
                'rope',
                [
                    [$this->query, 0],
                    [$this->keyCache, $cachePositionOffset],
                ],
                [
                    $position,
                    $p->dimension,
                    $p->kvDimension,
                    $p->headSize,
                    self::floatBits($p->ropeFrequencyBase),
                ],
                intdiv($p->dimension, 2),
            );
            $command->dispatch(
                'attention_scores',
                [
                    [$this->query, 0],
                    [$this->keyCache, $cacheLayerOffset],
                    [$this->attention, 0],
                ],
                [
                    $position,
                    $p->heads,
                    $p->headSize,
                    $p->kvDimension,
                    $p->kvMultiplier,
                    $p->sequenceLength,
                ],
                $p->heads * ($position + 1),
            );
            $command->dispatch(
                'softmax_heads',
                [[$this->attention, 0]],
                [$position, $p->heads, $p->sequenceLength],
                $p->heads,
            );
            $command->dispatch(
                'attention_values',
                [
                    [$this->valueCache, $cacheLayerOffset],
                    [$this->attention, 0],
                    [$this->xb, 0],
                ],
                [
                    $position,
                    $p->dimension,
                    $p->headSize,
                    $p->kvDimension,
                    $p->kvMultiplier,
                    $p->sequenceLength,
                ],
                $p->dimension,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->attentionOutputLayer($layer)],
                    [$this->xb, 0],
                    [$this->xb2, 0],
                ],
                [$p->dimension, $p->dimension],
                $p->dimension,
            );
            $command->dispatch(
                'add_inplace',
                [[$this->x, 0], [$this->xb2, 0]],
                [$p->dimension],
                $p->dimension,
            );
            $command->dispatch(
                'rmsnorm',
                [
                    [$this->x, 0],
                    [$this->weights, $this->layout->rmsFeedForwardLayer($layer)],
                    [$this->xb, 0],
                ],
                [$p->dimension, self::floatBits($p->rmsNormEpsilon)],
                256,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->feedForward1Layer($layer)],
                    [$this->xb, 0],
                    [$this->hidden, 0],
                ],
                [$p->dimension, $p->hiddenDimension],
                $p->hiddenDimension,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->feedForward3Layer($layer)],
                    [$this->xb, 0],
                    [$this->hidden2, 0],
                ],
                [$p->dimension, $p->hiddenDimension],
                $p->hiddenDimension,
            );
            $command->dispatch(
                'swiglu',
                [[$this->hidden, 0], [$this->hidden2, 0]],
                [$p->hiddenDimension],
                $p->hiddenDimension,
            );
            $command->dispatch(
                'matvec',
                [
                    [$this->weights, $this->layout->feedForward2Layer($layer)],
                    [$this->hidden, 0],
                    [$this->xb, 0],
                ],
                [$p->hiddenDimension, $p->dimension],
                $p->dimension,
            );
            $command->dispatch(
                'add_inplace',
                [[$this->x, 0], [$this->xb, 0]],
                [$p->dimension],
                $p->dimension,
            );
        }

        $command->dispatch(
            'rmsnorm',
            [
                [$this->x, 0],
                [$this->weights, $this->layout->rmsFinal],
                [$this->xb, 0],
            ],
            [$p->dimension, self::floatBits($p->rmsNormEpsilon)],
            256,
        );
        $command->dispatch(
            'matvec',
            [
                [$this->weights, $this->layout->classifier],
                [$this->xb, 0],
                [$this->logits, 0],
            ],
            [$p->dimension, $p->vocabularySize],
            $p->vocabularySize,
        );
        $command->finish();

        return $this->metal->readFloats($this->logits, $p->vocabularySize);
    }

    private static function floatBits(float $value): int
    {
        return unpack('V', pack('g', $value))[1];
    }
}
