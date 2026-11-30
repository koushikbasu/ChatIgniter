<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final readonly class WeightLayout
{
    public int $tokenEmbedding;
    public int $rmsAttention;
    public int $query;
    public int $key;
    public int $value;
    public int $attentionOutput;
    public int $rmsFeedForward;
    public int $feedForward1;
    public int $feedForward2;
    public int $feedForward3;
    public int $rmsFinal;
    public int $classifier;
    public int $expectedByteLength;

    public function __construct(public ModelConfig $config)
    {
        $cursor = 0;
        $this->tokenEmbedding = self::bytes($cursor);
        $cursor += $config->vocabularySize * $config->dimension;

        $this->rmsAttention = self::bytes($cursor);
        $cursor += $config->layers * $config->dimension;

        $this->query = self::bytes($cursor);
        $cursor += $config->layers * $config->dimension * $config->dimension;

        $this->key = self::bytes($cursor);
        $cursor += $config->layers * $config->dimension * $config->kvDimension;

        $this->value = self::bytes($cursor);
        $cursor += $config->layers * $config->dimension * $config->kvDimension;

        $this->attentionOutput = self::bytes($cursor);
        $cursor += $config->layers * $config->dimension * $config->dimension;

        $this->rmsFeedForward = self::bytes($cursor);
        $cursor += $config->layers * $config->dimension;

        $this->feedForward1 = self::bytes($cursor);
        $cursor += $config->layers
            * $config->dimension
            * $config->hiddenDimension;

        $this->feedForward2 = self::bytes($cursor);
        $cursor += $config->layers
            * $config->hiddenDimension
            * $config->dimension;

        $this->feedForward3 = self::bytes($cursor);
        $cursor += $config->layers
            * $config->dimension
            * $config->hiddenDimension;

        $this->rmsFinal = self::bytes($cursor);
        $cursor += $config->dimension;

        $cursor += $config->sequenceLength * intdiv($config->headSize, 2);
        $cursor += $config->sequenceLength * intdiv($config->headSize, 2);

        if ($config->sharedClassifier) {
            $this->classifier = $this->tokenEmbedding;
        } else {
            $this->classifier = self::bytes($cursor);
            $cursor += $config->vocabularySize * $config->dimension;
        }

        $this->expectedByteLength = self::bytes($cursor);
    }

    public function rmsAttentionLayer(int $layer): int
    {
        return $this->rmsAttention + self::bytes(
            $layer * $this->config->dimension,
        );
    }

    public function queryLayer(int $layer): int
    {
        return $this->query + self::bytes(
            $layer * $this->config->dimension * $this->config->dimension,
        );
    }

    public function keyLayer(int $layer): int
    {
        return $this->key + self::bytes(
            $layer * $this->config->dimension * $this->config->kvDimension,
        );
    }

    public function valueLayer(int $layer): int
    {
        return $this->value + self::bytes(
            $layer * $this->config->dimension * $this->config->kvDimension,
        );
    }

    public function attentionOutputLayer(int $layer): int
    {
        return $this->attentionOutput + self::bytes(
            $layer * $this->config->dimension * $this->config->dimension,
        );
    }

    public function rmsFeedForwardLayer(int $layer): int
    {
        return $this->rmsFeedForward + self::bytes(
            $layer * $this->config->dimension,
        );
    }

    public function feedForward1Layer(int $layer): int
    {
        return $this->feedForward1 + self::bytes(
            $layer * $this->config->dimension * $this->config->hiddenDimension,
        );
    }

    public function feedForward2Layer(int $layer): int
    {
        return $this->feedForward2 + self::bytes(
            $layer * $this->config->hiddenDimension * $this->config->dimension,
        );
    }

    public function feedForward3Layer(int $layer): int
    {
        return $this->feedForward3 + self::bytes(
            $layer * $this->config->dimension * $this->config->hiddenDimension,
        );
    }

    private static function bytes(int $floatCount): int
    {
        return $floatCount * 4;
    }
}

