<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final readonly class GgufTensor
{
    /**
     * @param list<int> $dimensions GGML order: input columns first.
     */
    public function __construct(
        public string $name,
        public array $dimensions,
        public int $type,
        public int $offset,
        public int $byteLength,
    ) {
    }
}
