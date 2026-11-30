<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use FFI;
use LogicException;

final class MetalCommand
{
    private FFI\CData $pool;
    private FFI\CData $commandBuffer;
    private FFI\CData $encoder;
    private bool $finished = false;

    /**
     * @param array<string, FFI\CData> $pipelines
     */
    public function __construct(
        private readonly ObjCRuntime $objc,
        FFI\CData $queue,
        private readonly array $pipelines,
    ) {
        $this->pool = $this->objc->autoreleasePool();
        $this->commandBuffer = $this->objc->id0($queue, 'commandBuffer');
        $this->encoder = $this->objc->id0(
            $this->commandBuffer,
            'computeCommandEncoder',
        );
    }

    /**
     * @param list<array{MetalBuffer, int}> $buffers
     * @param list<int> $parameters
     */
    public function dispatch(
        string $kernel,
        array $buffers,
        array $parameters,
        int $threads,
    ): void {
        if ($this->finished) {
            throw new LogicException('This Metal command has already finished.');
        }

        $this->objc->voidId(
            $this->encoder,
            'setComputePipelineState:',
            $this->pipelines[$kernel],
        );

        foreach ($buffers as $index => [$buffer, $byteOffset]) {
            $this->objc->voidIdU64U64(
                $this->encoder,
                'setBuffer:offset:atIndex:',
                $buffer->handle,
                $byteOffset,
                $index,
            );
        }

        $this->objc->voidUInt32s(
            $this->encoder,
            'setBytes:length:atIndex:',
            $parameters,
            count($buffers),
        );
        $this->objc->dispatch($this->encoder, $threads, min(256, $threads));
    }

    public function finish(): void
    {
        if ($this->finished) {
            return;
        }

        $this->objc->void0($this->encoder, 'endEncoding');
        $this->objc->void0($this->commandBuffer, 'commit');
        $this->objc->void0($this->commandBuffer, 'waitUntilCompleted');
        $this->objc->drain($this->pool);
        $this->finished = true;
    }

    public function __destruct()
    {
        $this->finish();
    }
}
