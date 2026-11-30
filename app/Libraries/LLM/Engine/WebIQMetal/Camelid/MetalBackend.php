<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use FFI;
use RuntimeException;

final class MetalBackend
{
    private FFI $metal;
    private ObjCRuntime $objc;
    private FFI\CData $device;
    private FFI\CData $queue;
    private FFI\CData $library;

    /** @var array<string, FFI\CData> */
    private array $pipelines = [];

    private bool $released = false;

    public function __construct()
    {
        $this->metal = FFI::cdef(
            <<<'C'
            typedef unsigned char uint8_t;
            void *MTLCreateSystemDefaultDevice(void);
            C,
            '/System/Library/Frameworks/Metal.framework/Metal',
        );
        $this->objc = new ObjCRuntime();
        $pool = $this->objc->autoreleasePool();

        try {
            $this->device = $this->metal->MTLCreateSystemDefaultDevice();
            if ($this->device === null || FFI::isNull($this->device)) {
                throw new RuntimeException('No default Apple Metal device is available.');
            }

            $this->queue = $this->objc->id0($this->device, 'newCommandQueue');
            if ($this->queue === null || FFI::isNull($this->queue)) {
                throw new RuntimeException('Metal could not create a command queue.');
            }

            $this->library = $this->compileLibrary(Kernels::source());
            foreach (Kernels::NAMES as $name) {
                $this->pipelines[$name] = $this->compilePipeline($name);
            }
        } finally {
            $this->objc->drain($pool);
        }
    }

    public function deviceName(): string
    {
        return $this->objc->phpString($this->objc->id0($this->device, 'name'));
    }

    public function buffer(int $byteLength, ?string $bytes = null): MetalBuffer
    {
        if ($byteLength < 1) {
            throw new RuntimeException('Metal buffers must contain at least one byte.');
        }
        if ($bytes !== null && strlen($bytes) > $byteLength) {
            throw new RuntimeException('Initial data is larger than the Metal buffer.');
        }

        $handle = $this->objc->idU64U64(
            $this->device,
            'newBufferWithLength:options:',
            $byteLength,
            0,
        );
        if ($handle === null || FFI::isNull($handle)) {
            throw new RuntimeException("Metal could not allocate {$byteLength} bytes.");
        }

        $buffer = new MetalBuffer($handle, $byteLength, $this->objc);
        if ($bytes !== null && $bytes !== '') {
            FFI::memcpy($this->objc->ptr0($handle, 'contents'), $bytes, strlen($bytes));
        }

        return $buffer;
    }

    public function bufferFromFile(
        string $path,
        int $fileOffset,
        int $byteLength,
        ?callable $onProgress = null,
    ): MetalBuffer {
        if ($fileOffset < 0 || $byteLength < 1) {
            throw new RuntimeException('Invalid file-backed Metal buffer range.');
        }
        $file = fopen($path, 'rb');
        if ($file === false || fseek($file, $fileOffset) !== 0) {
            if (is_resource($file)) {
                fclose($file);
            }
            throw new RuntimeException("Could not seek model data in {$path}.");
        }

        $buffer = $this->buffer($byteLength);
        $destination = $this->metal->cast(
            'uint8_t *',
            $this->objc->ptr0($buffer->handle, 'contents'),
        );
        $copied = 0;
        $chunkSize = 16 * 1024 * 1024;

        try {
            while ($copied < $byteLength) {
                $wanted = min($chunkSize, $byteLength - $copied);
                $bytes = fread($file, $wanted);
                if ($bytes === false || $bytes === '') {
                    throw new RuntimeException('Model data ended during Metal upload.');
                }
                $length = strlen($bytes);
                FFI::memcpy(FFI::addr($destination[$copied]), $bytes, $length);
                $copied += $length;
                if ($onProgress !== null) {
                    $onProgress($copied, $byteLength);
                }
            }
        } finally {
            fclose($file);
        }

        return $buffer;
    }

    /** @return list<float> */
    public function readFloats(MetalBuffer $buffer, int $count): array
    {
        $byteLength = $count * 4;
        if ($byteLength > $buffer->byteLength) {
            throw new RuntimeException('Float read exceeds the Metal buffer size.');
        }

        $pointer = $this->metal->cast(
            'uint8_t *',
            $this->objc->ptr0($buffer->handle, 'contents'),
        );
        $bytes = FFI::string($pointer, $byteLength);
        return array_values(unpack('g*', $bytes));
    }

    public function command(): MetalCommand
    {
        return new MetalCommand(
            $this->objc,
            $this->queue,
            $this->pipelines,
        );
    }

    public function release(): void
    {
        if ($this->released) {
            return;
        }

        foreach ($this->pipelines as $pipeline) {
            $this->objc->void0($pipeline, 'release');
        }
        $this->pipelines = [];
        $this->objc->void0($this->library, 'release');
        $this->objc->void0($this->queue, 'release');
        $this->released = true;
    }

    public function __destruct()
    {
        $this->release();
    }

    private function compileLibrary(string $sourceCode): FFI\CData
    {
        $error = $this->objc->objectPointer();
        $source = $this->objc->string($sourceCode);
        try {
            $library = $this->objc->idIdIdPtr(
                $this->device,
                'newLibraryWithSource:options:error:',
                $source,
                null,
                $error,
            );
        } finally {
            $this->objc->releaseString($source);
        }

        if ($library === null || FFI::isNull($library)) {
            throw new RuntimeException(
                'Metal shader compilation failed: ' . $this->errorMessage($error),
            );
        }

        return $library;
    }

    private function compilePipeline(string $name): FFI\CData
    {
        $functionName = $this->objc->string($name);
        try {
            $function = $this->objc->idId(
                $this->library,
                'newFunctionWithName:',
                $functionName,
            );
        } finally {
            $this->objc->releaseString($functionName);
        }

        if ($function === null || FFI::isNull($function)) {
            throw new RuntimeException("Metal kernel is missing: {$name}");
        }

        $error = $this->objc->objectPointer();
        try {
            $pipeline = $this->objc->idIdPtr(
                $this->device,
                'newComputePipelineStateWithFunction:error:',
                $function,
                $error,
            );
        } finally {
            $this->objc->void0($function, 'release');
        }

        if ($pipeline === null || FFI::isNull($pipeline)) {
            throw new RuntimeException(
                "Metal pipeline {$name} failed: " . $this->errorMessage($error),
            );
        }

        return $pipeline;
    }

    private function errorMessage(FFI\CData $error): string
    {
        $object = $error[0];
        if ($object === null || FFI::isNull($object)) {
            return 'unknown error';
        }

        $description = $this->objc->id0($object, 'localizedDescription');
        return $this->objc->phpString($description);
    }
}
