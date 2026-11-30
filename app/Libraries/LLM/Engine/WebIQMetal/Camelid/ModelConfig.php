<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use RuntimeException;

final readonly class ModelConfig
{
    public int $kvDimension;
    public int $headSize;
    public int $kvMultiplier;

    public function __construct(
        public int $dimension,
        public int $hiddenDimension,
        public int $layers,
        public int $heads,
        public int $kvHeads,
        public int $vocabularySize,
        public int $sequenceLength,
        public bool $sharedClassifier,
        public float $rmsNormEpsilon = 1.0e-5,
        public float $ropeFrequencyBase = 10_000.0,
    ) {
        if (
            $dimension < 1
            || $hiddenDimension < 1
            || $layers < 1
            || $heads < 1
            || $kvHeads < 1
            || $vocabularySize < 1
            || $sequenceLength < 1
            || $rmsNormEpsilon <= 0.0
            || $ropeFrequencyBase <= 0.0
        ) {
            throw new RuntimeException('The model header contains invalid dimensions.');
        }
        if ($dimension % $heads !== 0 || $heads % $kvHeads !== 0) {
            throw new RuntimeException('The model has incompatible attention dimensions.');
        }

        $this->headSize = intdiv($dimension, $heads);
        $this->kvDimension = intdiv($dimension * $kvHeads, $heads);
        $this->kvMultiplier = intdiv($heads, $kvHeads);
    }
}
