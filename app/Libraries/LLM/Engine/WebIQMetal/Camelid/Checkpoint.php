<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use RuntimeException;

final class Checkpoint
{
    private const HEADER_BYTES = 28;

    public readonly ModelConfig $config;
    public readonly WeightLayout $layout;
    private ?string $weights;

    public function __construct(public readonly string $path)
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Model checkpoint is not readable: {$path}");
        }

        $header = file_get_contents($path, false, null, 0, self::HEADER_BYTES);
        if ($header === false || strlen($header) !== self::HEADER_BYTES) {
            throw new RuntimeException('Could not read the model checkpoint header.');
        }

        $values = array_values(unpack('V7', $header));
        $signedVocabulary = self::signedInt32($values[5]);
        $this->config = new ModelConfig(
            dimension: $values[0],
            hiddenDimension: $values[1],
            layers: $values[2],
            heads: $values[3],
            kvHeads: $values[4],
            vocabularySize: abs($signedVocabulary),
            sequenceLength: $values[6],
            sharedClassifier: $signedVocabulary > 0,
        );
        $this->layout = new WeightLayout($this->config);

        $actualWeightBytes = filesize($path) - self::HEADER_BYTES;
        if ($actualWeightBytes !== $this->layout->expectedByteLength) {
            throw new RuntimeException(
                "Checkpoint weight size mismatch: expected "
                . "{$this->layout->expectedByteLength}, found {$actualWeightBytes}.",
            );
        }

        $weights = file_get_contents($path, false, null, self::HEADER_BYTES);
        if ($weights === false || strlen($weights) !== $actualWeightBytes) {
            throw new RuntimeException('Could not read all model weights.');
        }
        $this->weights = $weights;
    }

    public function takeWeights(): string
    {
        if ($this->weights === null) {
            throw new RuntimeException('Checkpoint weights were already transferred.');
        }

        $weights = $this->weights;
        $this->weights = null;
        return $weights;
    }

    private static function signedInt32(int $value): int
    {
        return $value >= 0x80000000 ? $value - 0x100000000 : $value;
    }
}
