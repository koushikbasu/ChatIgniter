<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use RuntimeException;

final class Tokenizer implements TokenCodec
{
    /** @var list<string> */
    private array $vocabulary = [];

    /** @var list<float> */
    private array $scores = [];

    /** @var array<string, int> */
    private array $ids = [];

    private int $maxTokenLength;

    public function __construct(string $path, int $vocabularySize)
    {
        $file = fopen($path, 'rb');
        if ($file === false) {
            throw new RuntimeException("Tokenizer is not readable: {$path}");
        }

        try {
            $this->maxTokenLength = self::readUInt32($file);
            for ($id = 0; $id < $vocabularySize; $id++) {
                $scoreBytes = self::readExact($file, 4);
                $score = unpack('g', $scoreBytes)[1];
                $length = self::readUInt32($file);
                $piece = self::readExact($file, $length);
                $this->scores[] = $score;
                $this->vocabulary[] = $piece;
                $this->ids[$piece] = $id;
            }
        } finally {
            fclose($file);
        }
    }

    /** @return list<int> */
    public function encode(
        string $text,
        bool $bos = true,
        bool $eos = false,
        bool $parseSpecial = false,
    ): array
    {
        $tokens = [];
        if ($bos) {
            $tokens[] = 1;
        }

        if ($parseSpecial) {
            $parts = preg_split(
                '/(<\/s>|<s>)/',
                $text,
                -1,
                PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
            );
            if ($parts === false) {
                throw new RuntimeException('Could not partition tokenizer specials.');
            }
            foreach ($parts as $part) {
                if ($part === '</s>') {
                    $tokens[] = 2;
                } elseif ($part === '<s>') {
                    $tokens[] = 1;
                } else {
                    array_push($tokens, ...$this->encodePlain($part));
                }
            }
        } else {
            array_push($tokens, ...$this->encodePlain($text));
        }

        if ($eos) {
            $tokens[] = 2;
        }

        return array_values($tokens);
    }

    public function isStopToken(int $token): bool
    {
        return $token === 1 || $token === 2;
    }

    public function resetDecoder(): void
    {
        // SentencePiece byte tokens are emitted directly by the legacy decoder.
    }

    /** @return list<int> */
    private function encodePlain(string $text): array
    {
        $tokens = [];
        if ($text !== '') {
            $dummyPrefix = $this->ids[' '] ?? null;
            if ($dummyPrefix === null) {
                throw new RuntimeException('Tokenizer has no dummy-prefix token.');
            }
            $tokens[] = $dummyPrefix;
        }

        $length = strlen($text);
        for ($offset = 0; $offset < $length;) {
            $codepointLength = self::utf8Length(ord($text[$offset]));
            $available = min($codepointLength, $length - $offset);
            $piece = substr($text, $offset, $available);
            $offset += $available;

            if (isset($this->ids[$piece])) {
                $tokens[] = $this->ids[$piece];
                continue;
            }

            for ($byte = 0; $byte < strlen($piece); $byte++) {
                $tokens[] = ord($piece[$byte]) + 3;
            }
        }

        while (count($tokens) > 1) {
            $bestScore = -INF;
            $bestId = -1;
            $bestIndex = -1;
            $tokenCount = count($tokens);

            for ($index = 0; $index < $tokenCount - 1; $index++) {
                $merged = $this->vocabulary[$tokens[$index]]
                    . $this->vocabulary[$tokens[$index + 1]];
                $id = $this->ids[$merged] ?? -1;
                if ($id !== -1 && $this->scores[$id] > $bestScore) {
                    $bestScore = $this->scores[$id];
                    $bestId = $id;
                    $bestIndex = $index;
                }
            }

            if ($bestIndex === -1) {
                break;
            }

            $tokens[$bestIndex] = $bestId;
            array_splice($tokens, $bestIndex + 1, 1);
        }

        return array_values($tokens);
    }

    public function decode(int $previousToken, int $token): string
    {
        $piece = $this->vocabulary[$token] ?? '';
        if ($previousToken === 1 && str_starts_with($piece, ' ')) {
            $piece = substr($piece, 1);
        }

        if (preg_match('/^<0x([0-9A-Fa-f]{2})>$/', $piece, $match) === 1) {
            return chr(hexdec($match[1]));
        }

        return $piece;
    }

    public function printable(string $piece): string
    {
        if (strlen($piece) !== 1) {
            return $piece;
        }

        $byte = ord($piece);
        if ($byte >= 32 || in_array($byte, [9, 10, 13], true)) {
            return $piece;
        }
        return '';
    }

    private static function utf8Length(int $firstByte): int
    {
        return match (true) {
            ($firstByte & 0x80) === 0 => 1,
            ($firstByte & 0xE0) === 0xC0 => 2,
            ($firstByte & 0xF0) === 0xE0 => 3,
            ($firstByte & 0xF8) === 0xF0 => 4,
            default => 1,
        };
    }

    /** @param resource $file */
    private static function readUInt32($file): int
    {
        return unpack('V', self::readExact($file, 4))[1];
    }

    /** @param resource $file */
    private static function readExact($file, int $length): string
    {
        $bytes = '';
        while (strlen($bytes) < $length && !feof($file)) {
            $chunk = fread($file, $length - strlen($bytes));
            if ($chunk === false) {
                throw new RuntimeException('Tokenizer read failed.');
            }
            $bytes .= $chunk;
        }
        if (strlen($bytes) !== $length) {
            throw new RuntimeException('Tokenizer ended unexpectedly.');
        }

        return $bytes;
    }
}
