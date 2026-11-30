<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use RuntimeException;

final class GgufFile
{
    public const TYPE_F32 = 0;
    public const TYPE_Q8_0 = 8;

    public readonly int $version;
    public readonly int $dataOffset;
    public readonly int $dataByteLength;

    /** @var array<string, mixed> */
    private array $metadata = [];

    /** @var array<string, GgufTensor> */
    private array $tensors = [];

    /** @var resource */
    private $file;
    private int $position = 0;
    private int $fileSize;

    public function __construct(
        public readonly string $path,
        ?int $declaredFileSize = null,
    )
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("GGUF model is not readable: {$path}");
        }

        $size = filesize($path);
        if (!is_int($size) || $size < 24) {
            throw new RuntimeException('GGUF file is too small.');
        }
        $this->fileSize = $declaredFileSize ?? $size;
        if ($this->fileSize < $size) {
            throw new RuntimeException('Declared GGUF size is smaller than the local file.');
        }

        $file = fopen($path, 'rb');
        if ($file === false) {
            throw new RuntimeException("Could not open GGUF model: {$path}");
        }
        $this->file = $file;

        try {
            if ($this->readExact(4) !== 'GGUF') {
                throw new RuntimeException('Invalid GGUF magic.');
            }
            $this->version = $this->readUInt32();
            if ($this->version < 2 || $this->version > 3) {
                throw new RuntimeException(
                    "Unsupported GGUF version {$this->version}; expected 2 or 3.",
                );
            }

            $tensorCount = $this->readUInt64();
            $metadataCount = $this->readUInt64();
            if ($tensorCount > 100_000 || $metadataCount > 100_000) {
                throw new RuntimeException('GGUF header counts are unreasonable.');
            }

            for ($index = 0; $index < $metadataCount; $index++) {
                $key = $this->readString();
                if (array_key_exists($key, $this->metadata)) {
                    throw new RuntimeException("Duplicate GGUF metadata key: {$key}");
                }
                $type = $this->readUInt32();
                $this->metadata[$key] = $this->readValue($type);
            }

            /** @var list<array{name: string, dimensions: list<int>, type: int, offset: int}> $raw */
            $raw = [];
            for ($index = 0; $index < $tensorCount; $index++) {
                $name = $this->readString();
                $dimensionCount = $this->readUInt32();
                if ($dimensionCount < 1 || $dimensionCount > 4) {
                    throw new RuntimeException(
                        "Tensor {$name} has invalid dimension count {$dimensionCount}.",
                    );
                }
                $dimensions = [];
                for ($dimension = 0; $dimension < $dimensionCount; $dimension++) {
                    $value = $this->readUInt64();
                    if ($value < 1) {
                        throw new RuntimeException("Tensor {$name} has an empty dimension.");
                    }
                    $dimensions[] = $value;
                }
                $raw[] = [
                    'name' => $name,
                    'dimensions' => $dimensions,
                    'type' => $this->readUInt32(),
                    'offset' => $this->readUInt64(),
                ];
            }

            $alignment = $this->metadataInt('general.alignment', 32);
            if ($alignment < 1 || ($alignment & ($alignment - 1)) !== 0) {
                throw new RuntimeException("Invalid GGUF alignment: {$alignment}");
            }
            $this->dataOffset = self::align($this->position, $alignment);
            $this->dataByteLength = $this->fileSize - $this->dataOffset;

            foreach ($raw as $descriptor) {
                $name = $descriptor['name'];
                if (isset($this->tensors[$name])) {
                    throw new RuntimeException("Duplicate GGUF tensor: {$name}");
                }
                $byteLength = self::tensorByteLength(
                    $name,
                    $descriptor['dimensions'],
                    $descriptor['type'],
                );
                $end = $descriptor['offset'] + $byteLength;
                if ($descriptor['offset'] < 0 || $end > $this->dataByteLength) {
                    throw new RuntimeException("Tensor {$name} extends beyond the GGUF file.");
                }
                $this->tensors[$name] = new GgufTensor(
                    name: $name,
                    dimensions: $descriptor['dimensions'],
                    type: $descriptor['type'],
                    offset: $descriptor['offset'],
                    byteLength: $byteLength,
                );
            }
        } finally {
            fclose($this->file);
        }
    }

    public function modelName(): string
    {
        return $this->metadataString('general.name', basename($this->path));
    }

    public function config(?int $contextLimit = null): ModelConfig
    {
        $architecture = $this->metadataString('general.architecture');
        if ($architecture !== 'llama') {
            throw new RuntimeException(
                "Only llama GGUF architecture is supported, found {$architecture}.",
            );
        }

        $context = $this->metadataInt('llama.context_length');
        if ($contextLimit !== null) {
            if ($contextLimit < 1) {
                throw new RuntimeException('Context limit must be positive.');
            }
            $context = min($context, $contextLimit);
        }

        $vocabulary = $this->metadataArray('tokenizer.ggml.tokens');
        return new ModelConfig(
            dimension: $this->metadataInt('llama.embedding_length'),
            hiddenDimension: $this->metadataInt('llama.feed_forward_length'),
            layers: $this->metadataInt('llama.block_count'),
            heads: $this->metadataInt('llama.attention.head_count'),
            kvHeads: $this->metadataInt(
                'llama.attention.head_count_kv',
                $this->metadataInt('llama.attention.head_count'),
            ),
            vocabularySize: count($vocabulary),
            sequenceLength: $context,
            sharedClassifier: !isset($this->tensors['output.weight']),
            rmsNormEpsilon: $this->metadataFloat(
                'llama.attention.layer_norm_rms_epsilon',
                1.0e-5,
            ),
            ropeFrequencyBase: $this->metadataFloat('llama.rope.freq_base', 10_000.0),
        );
    }

    public function tensor(string $name): GgufTensor
    {
        return $this->tensors[$name]
            ?? throw new RuntimeException("Required GGUF tensor is missing: {$name}");
    }

    /** @return list<string> */
    public function tensorNames(): array
    {
        return array_keys($this->tensors);
    }

    public function metadataString(string $key, ?string $default = null): string
    {
        $value = $this->metadata[$key] ?? $default;
        if (!is_string($value)) {
            throw new RuntimeException("GGUF metadata {$key} must be a string.");
        }
        return $value;
    }

    public function hasMetadata(string $key): bool
    {
        return array_key_exists($key, $this->metadata);
    }

    public function metadataInt(string $key, ?int $default = null): int
    {
        $value = $this->metadata[$key] ?? $default;
        if (!is_int($value)) {
            throw new RuntimeException("GGUF metadata {$key} must be an integer.");
        }
        return $value;
    }

    public function metadataFloat(string $key, ?float $default = null): float
    {
        $value = $this->metadata[$key] ?? $default;
        if (!is_float($value) && !is_int($value)) {
            throw new RuntimeException("GGUF metadata {$key} must be numeric.");
        }
        return (float) $value;
    }

    public function metadataBool(string $key, bool $default): bool
    {
        $value = $this->metadata[$key] ?? $default;
        if (!is_bool($value)) {
            throw new RuntimeException("GGUF metadata {$key} must be a boolean.");
        }
        return $value;
    }

    /** @return list<mixed> */
    public function metadataArray(string $key): array
    {
        $value = $this->metadata[$key] ?? null;
        if (!is_array($value)) {
            throw new RuntimeException("GGUF metadata {$key} must be an array.");
        }
        return array_values($value);
    }

    private function readValue(int $type): mixed
    {
        return match ($type) {
            0 => ord($this->readExact(1)),
            1 => unpack('c', $this->readExact(1))[1],
            2 => unpack('v', $this->readExact(2))[1],
            3 => self::signed(unpack('v', $this->readExact(2))[1], 16),
            4 => $this->readUInt32(),
            5 => self::signed($this->readUInt32(), 32),
            6 => unpack('g', $this->readExact(4))[1],
            7 => ord($this->readExact(1)) !== 0,
            8 => $this->readString(),
            9 => $this->readArray(),
            10 => $this->readUInt64(),
            11 => unpack('q', $this->readExact(8))[1],
            12 => unpack('e', $this->readExact(8))[1],
            default => throw new RuntimeException(
                "Unsupported GGUF metadata value type: {$type}",
            ),
        };
    }

    /** @return list<mixed> */
    private function readArray(): array
    {
        $type = $this->readUInt32();
        if ($type === 9) {
            throw new RuntimeException('Nested GGUF metadata arrays are unsupported.');
        }
        $length = $this->readUInt64();
        if ($length > 1_000_000) {
            throw new RuntimeException("GGUF metadata array is too large: {$length}");
        }
        $values = [];
        for ($index = 0; $index < $length; $index++) {
            $values[] = $this->readValue($type);
        }
        return $values;
    }

    private function readString(): string
    {
        $length = $this->readUInt64();
        if ($length > 16 * 1024 * 1024) {
            throw new RuntimeException("GGUF string is too large: {$length}");
        }
        return $this->readExact($length);
    }

    private function readUInt32(): int
    {
        return unpack('V', $this->readExact(4))[1];
    }

    private function readUInt64(): int
    {
        $value = unpack('P', $this->readExact(8))[1];
        if (!is_int($value) || $value < 0) {
            throw new RuntimeException('GGUF uint64 exceeds the PHP integer range.');
        }
        return $value;
    }

    private function readExact(int $length): string
    {
        $bytes = '';
        while (strlen($bytes) < $length && !feof($this->file)) {
            $chunk = fread($this->file, $length - strlen($bytes));
            if ($chunk === false) {
                throw new RuntimeException('GGUF read failed.');
            }
            $bytes .= $chunk;
        }
        if (strlen($bytes) !== $length) {
            throw new RuntimeException('GGUF ended unexpectedly.');
        }
        $this->position += $length;
        return $bytes;
    }

    /** @param list<int> $dimensions */
    private static function tensorByteLength(
        string $name,
        array $dimensions,
        int $type,
    ): int {
        [$blockSize, $blockBytes] = match ($type) {
            self::TYPE_F32 => [1, 4],
            self::TYPE_Q8_0 => [32, 34],
            default => throw new RuntimeException(
                "Tensor {$name} uses unsupported GGML type {$type}; "
                . 'this build accepts only F32 norms and Q8_0 matrices.',
            ),
        };

        if ($dimensions[0] % $blockSize !== 0) {
            throw new RuntimeException(
                "Tensor {$name} first dimension is not Q8_0 block-aligned.",
            );
        }
        $elements = 1;
        foreach ($dimensions as $dimension) {
            $elements *= $dimension;
        }
        return intdiv($elements, $blockSize) * $blockBytes;
    }

    private static function align(int $value, int $alignment): int
    {
        return ($value + $alignment - 1) & ~($alignment - 1);
    }

    private static function signed(int $value, int $bits): int
    {
        $sign = 1 << ($bits - 1);
        return ($value & $sign) === 0 ? $value : $value - (1 << $bits);
    }
}
