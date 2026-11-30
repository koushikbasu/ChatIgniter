<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final readonly class GenerationResult
{
    public function __construct(
        public string $text,
        public int $promptTokens,
        public int $generatedTokens,
        public int $forwardPasses,
        public float $seconds,
    ) {
    }

    public function tokensPerSecond(): float
    {
        return $this->seconds > 0.0
            ? $this->forwardPasses / $this->seconds
            : 0.0;
    }

    public function generatedTokensPerSecond(): float
    {
        return $this->seconds > 0.0
            ? $this->generatedTokens / $this->seconds
            : 0.0;
    }
}
