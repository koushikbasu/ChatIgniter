<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

interface TokenCodec
{
    /** @return list<int> */
    public function encode(
        string $text,
        bool $bos = true,
        bool $eos = false,
        bool $parseSpecial = false,
    ): array;

    public function decode(int $previousToken, int $token): string;

    public function printable(string $piece): string;

    public function isStopToken(int $token): bool;

    public function resetDecoder(): void;
}
