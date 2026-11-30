<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use FFI;

final class MetalBuffer
{
    private bool $released = false;

    public function __construct(
        public readonly FFI\CData $handle,
        public readonly int $byteLength,
        private readonly ObjCRuntime $objc,
    ) {
    }

    public function release(): void
    {
        if (!$this->released) {
            $this->objc->void0($this->handle, 'release');
            $this->released = true;
        }
    }

    public function __destruct()
    {
        $this->release();
    }
}

