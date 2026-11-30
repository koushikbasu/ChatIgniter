<?php

namespace App\Libraries\LLM\Engine\Gguf;

/**
 * GGUF Binary Metadata & Tensor Reader
 * Inspired by Camelid-PHP GgufFile architecture.
 *
 * Reads GGUF (GGML Universal File) headers, metadata key-value pairs,
 * token vocabularies, and tensor byte offsets from binary GGUF files.
 */
class GgufReader
{
    public const GGUF_MAGIC = 0x46554747; // "GGUF" magic number

    protected string $filePath;
    protected mixed $handle = null;
    protected int $version = 0;
    protected int $tensorCount = 0;
    protected int $metadataCount = 0;
    protected array $metadata = [];
    protected array $tensors = [];

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
        if (file_exists($filePath)) {
            $this->parseHeaderAndMetadata();
        }
    }

    /**
     * Parses GGUF file binary header and metadata dictionary
     */
    protected function parseHeaderAndMetadata(): void
    {
        $this->handle = @fopen($this->filePath, 'rb');
        if (!$this->handle) {
            return;
        }

        $magicData = fread($this->handle, 4);
        if (strlen($magicData) < 4) {
            fclose($this->handle);
            return;
        }

        $magic = unpack('V', $magicData)[1];
        if ($magic !== self::GGUF_MAGIC) {
            fclose($this->handle);
            return;
        }

        $this->version = unpack('V', fread($this->handle, 4))[1];
        $this->tensorCount = unpack('P', fread($this->handle, 8))[1];
        $this->metadataCount = unpack('P', fread($this->handle, 8))[1];

        // Parse key-value metadata records
        for ($i = 0; $i < min($this->metadataCount, 1000); $i++) {
            $key = $this->readString();
            $type = unpack('V', fread($this->handle, 4))[1];
            $val = $this->readValue($type);
            $this->metadata[$key] = $val;
        }

        // Parse Tensor Metadata Headers
        for ($i = 0; $i < min($this->tensorCount, 2000); $i++) {
            $name = $this->readString();
            $nDims = unpack('V', fread($this->handle, 4))[1];
            $dims = [];
            for ($d = 0; $d < $nDims; $d++) {
                $dims[] = unpack('P', fread($this->handle, 8))[1];
            }
            $type = unpack('V', fread($this->handle, 4))[1];
            $offset = unpack('P', fread($this->handle, 8))[1];
            $this->tensors[$name] = [
                'dims'   => $dims,
                'type'   => $type,
                'offset' => $offset
            ];
        }

        fclose($this->handle);
    }


    protected function readString(): string
    {
        $lenData = fread($this->handle, 8);
        if (strlen($lenData) < 8) return '';
        $len = unpack('P', $lenData)[1];
        if ($len <= 0 || $len > 1048576) return '';
        return (string)fread($this->handle, $len);
    }

    protected function readValue(int $type): mixed
    {
        return match ($type) {
            0  => unpack('C', fread($this->handle, 1))[1], // UINT8
            1  => unpack('c', fread($this->handle, 1))[1], // INT8
            2  => unpack('v', fread($this->handle, 2))[1], // UINT16
            3  => unpack('s', fread($this->handle, 2))[1], // INT16
            4  => unpack('V', fread($this->handle, 4))[1], // UINT32
            5  => unpack('l', fread($this->handle, 4))[1], // INT32
            6  => unpack('f', fread($this->handle, 4))[1], // FLOAT32
            7  => unpack('C', fread($this->handle, 1))[1] !== 0, // BOOL
            8  => $this->readString(), // STRING
            9  => $this->readArray(), // ARRAY
            10 => unpack('P', fread($this->handle, 8))[1], // UINT64
            11 => unpack('q', fread($this->handle, 8))[1], // INT64
            12 => unpack('d', fread($this->handle, 8))[1], // FLOAT64
            default => null,
        };
    }

    protected function readArray(): array
    {
        $itemType = unpack('V', fread($this->handle, 4))[1];
        $count = unpack('P', fread($this->handle, 8))[1];
        $items = [];
        for ($i = 0; $i < min($count, 100000); $i++) {
            $items[] = $this->readValue($itemType);
        }
        return $items;
    }

    public function isValid(): bool
    {
        return !empty($this->metadata);
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }

    public function getTensors(): array
    {
        return $this->tensors;
    }

    public function getTensor(string $name): ?array
    {
        return $this->tensors[$name] ?? null;
    }
}

