<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use InvalidArgumentException;
use RuntimeException;

final class GgufLlamaModel implements LanguageModel
{
    public readonly ModelConfig $config;
    public readonly string $modelName;
    public readonly int $weightBytes;

    /** @var array<string, GgufTensor> */
    private array $tensors = [];
    private ?GgufTensor $ropeFactors = null;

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
        GgufFile $gguf,
        ?int $contextLimit = null,
        ?callable $onLoadProgress = null,
    ) {
        $this->config = $gguf->config($contextLimit);
        $this->modelName = $gguf->modelName();
        $this->weightBytes = $gguf->dataByteLength;
        $p = $this->config;

        $this->remember($gguf, 'token_embd.weight', [$p->dimension, $p->vocabularySize], GgufFile::TYPE_Q8_0);
        $this->remember($gguf, 'output_norm.weight', [$p->dimension], GgufFile::TYPE_F32);
        if ($p->sharedClassifier) {
            $this->tensors['output.weight'] = $this->tensors['token_embd.weight'];
        } else {
            $this->remember($gguf, 'output.weight', [$p->dimension, $p->vocabularySize], GgufFile::TYPE_Q8_0);
        }
        if (in_array('rope_freqs.weight', $gguf->tensorNames(), true)) {
            $this->remember(
                $gguf,
                'rope_freqs.weight',
                [intdiv($p->headSize, 2)],
                GgufFile::TYPE_F32,
            );
            $this->ropeFactors = $this->tensor('rope_freqs.weight');
        }

        for ($layer = 0; $layer < $p->layers; $layer++) {
            $prefix = "blk.{$layer}";
            $this->remember($gguf, "{$prefix}.attn_norm.weight", [$p->dimension], GgufFile::TYPE_F32);
            $this->remember($gguf, "{$prefix}.attn_q.weight", [$p->dimension, $p->dimension], GgufFile::TYPE_Q8_0);
            $this->remember($gguf, "{$prefix}.attn_k.weight", [$p->dimension, $p->kvDimension], GgufFile::TYPE_Q8_0);
            $this->remember($gguf, "{$prefix}.attn_v.weight", [$p->dimension, $p->kvDimension], GgufFile::TYPE_Q8_0);
            $this->remember($gguf, "{$prefix}.attn_output.weight", [$p->dimension, $p->dimension], GgufFile::TYPE_Q8_0);
            $this->remember($gguf, "{$prefix}.ffn_norm.weight", [$p->dimension], GgufFile::TYPE_F32);
            $this->remember($gguf, "{$prefix}.ffn_gate.weight", [$p->dimension, $p->hiddenDimension], GgufFile::TYPE_Q8_0);
            $this->remember($gguf, "{$prefix}.ffn_up.weight", [$p->dimension, $p->hiddenDimension], GgufFile::TYPE_Q8_0);
            $this->remember($gguf, "{$prefix}.ffn_down.weight", [$p->hiddenDimension, $p->dimension], GgufFile::TYPE_Q8_0);
        }

        $this->weights = $metal->bufferFromFile(
            $gguf->path,
            $gguf->dataOffset,
            $gguf->dataByteLength,
            $onLoadProgress,
        );

        $floatBytes = static fn (int $count): int => $count * 4;
        $this->x = $metal->buffer($floatBytes($p->dimension));
        $this->xb = $metal->buffer($floatBytes($p->dimension));
        $this->xb2 = $metal->buffer($floatBytes($p->dimension));
        $this->hidden = $metal->buffer($floatBytes($p->hiddenDimension));
        $this->hidden2 = $metal->buffer($floatBytes($p->hiddenDimension));
        $this->query = $metal->buffer($floatBytes($p->dimension));
        $this->keyCache = $metal->buffer($floatBytes(
            $p->layers * $p->sequenceLength * $p->kvDimension,
        ));
        $this->valueCache = $metal->buffer($floatBytes(
            $p->layers * $p->sequenceLength * $p->kvDimension,
        ));
        $this->attention = $metal->buffer($floatBytes(
            $p->heads * $p->sequenceLength,
        ));
        $this->logits = $metal->buffer($floatBytes($p->vocabularySize));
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
        $command->dispatch(
            'q8_embedding',
            [
                [$this->weights, $this->tensor('token_embd.weight')->offset],
                [$this->x, 0],
            ],
            [$p->dimension, $token],
            $p->dimension,
        );

        for ($layer = 0; $layer < $p->layers; $layer++) {
            $prefix = "blk.{$layer}";
            $cacheLayerOffset = $layer
                * $p->sequenceLength
                * $p->kvDimension
                * 4;
            $cachePositionOffset = $cacheLayerOffset
                + $position * $p->kvDimension * 4;

            $this->rmsNorm(
                $command,
                $this->x,
                $this->tensor("{$prefix}.attn_norm.weight"),
                $this->xb,
            );
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.attn_q.weight"),
                $this->xb,
                $this->query,
                $p->dimension,
                $p->dimension,
            );
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.attn_k.weight"),
                $this->xb,
                $this->keyCache,
                $p->dimension,
                $p->kvDimension,
                $cachePositionOffset,
            );
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.attn_v.weight"),
                $this->xb,
                $this->valueCache,
                $p->dimension,
                $p->kvDimension,
                $cachePositionOffset,
            );
            $ropeBuffers = [
                [$this->query, 0],
                [$this->keyCache, $cachePositionOffset],
            ];
            if ($this->ropeFactors !== null) {
                $ropeBuffers[] = [
                    $this->weights,
                    $this->ropeFactors->offset,
                ];
            }
            $command->dispatch(
                $this->ropeFactors === null ? 'rope' : 'rope_scaled',
                $ropeBuffers,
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
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.attn_output.weight"),
                $this->xb,
                $this->xb2,
                $p->dimension,
                $p->dimension,
            );
            $command->dispatch(
                'add_inplace',
                [[$this->x, 0], [$this->xb2, 0]],
                [$p->dimension],
                $p->dimension,
            );

            $this->rmsNorm(
                $command,
                $this->x,
                $this->tensor("{$prefix}.ffn_norm.weight"),
                $this->xb,
            );
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.ffn_gate.weight"),
                $this->xb,
                $this->hidden,
                $p->dimension,
                $p->hiddenDimension,
            );
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.ffn_up.weight"),
                $this->xb,
                $this->hidden2,
                $p->dimension,
                $p->hiddenDimension,
            );
            $command->dispatch(
                'swiglu',
                [[$this->hidden, 0], [$this->hidden2, 0]],
                [$p->hiddenDimension],
                $p->hiddenDimension,
            );
            $this->matvec(
                $command,
                $this->tensor("{$prefix}.ffn_down.weight"),
                $this->hidden,
                $this->xb,
                $p->hiddenDimension,
                $p->dimension,
            );
            $command->dispatch(
                'add_inplace',
                [[$this->x, 0], [$this->xb, 0]],
                [$p->dimension],
                $p->dimension,
            );
        }

        $this->rmsNorm(
            $command,
            $this->x,
            $this->tensor('output_norm.weight'),
            $this->xb,
        );
        $this->matvec(
            $command,
            $this->tensor('output.weight'),
            $this->xb,
            $this->logits,
            $p->dimension,
            $p->vocabularySize,
        );
        $command->finish();

        return $this->metal->readFloats($this->logits, $p->vocabularySize);
    }

    private function rmsNorm(
        MetalCommand $command,
        MetalBuffer $input,
        GgufTensor $weight,
        MetalBuffer $output,
    ): void {
        $command->dispatch(
            'rmsnorm',
            [
                [$input, 0],
                [$this->weights, $weight->offset],
                [$output, 0],
            ],
            [
                $this->config->dimension,
                self::floatBits($this->config->rmsNormEpsilon),
            ],
            256,
        );
    }

    private function matvec(
        MetalCommand $command,
        GgufTensor $weight,
        MetalBuffer $input,
        MetalBuffer $output,
        int $columns,
        int $rows,
        int $outputOffset = 0,
    ): void {
        $command->dispatch(
            'q8_matvec',
            [
                [$this->weights, $weight->offset],
                [$input, 0],
                [$output, $outputOffset],
            ],
            [$columns, $rows],
            $rows * 32,
        );
    }

    /** @param list<int> $dimensions */
    private function remember(
        GgufFile $gguf,
        string $name,
        array $dimensions,
        int $type,
    ): void {
        $tensor = $gguf->tensor($name);
        if ($tensor->dimensions !== $dimensions) {
            throw new RuntimeException(
                "Tensor {$name} shape mismatch: expected ["
                . implode(', ', $dimensions)
                . '], found ['
                . implode(', ', $tensor->dimensions)
                . '].',
            );
        }
        if ($tensor->type !== $type) {
            throw new RuntimeException(
                "Tensor {$name} has GGML type {$tensor->type}; expected {$type}.",
            );
        }
        $this->tensors[$name] = $tensor;
    }

    private function tensor(string $name): GgufTensor
    {
        return $this->tensors[$name];
    }

    private static function floatBits(float $value): int
    {
        return unpack('V', pack('g', $value))[1];
    }
}
