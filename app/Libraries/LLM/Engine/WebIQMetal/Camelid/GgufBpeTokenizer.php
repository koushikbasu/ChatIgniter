<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use RuntimeException;

/** Dependency-free GPT-2/tiktoken-style BPE tokenizer for Llama 3 GGUF. */
final class GgufBpeTokenizer implements TokenCodec
{
    private const PRETOKEN_PATTERN =
        "/(?i:'s|'t|'re|'ve|'m|'ll|'d)"
        . "|[^\\r\\n\\p{L}\\p{N}]?\\p{L}+"
        . "|\\p{N}{1,3}"
        . "| ?[^\\s\\p{L}\\p{N}]+[\\r\\n]*"
        . "|\\s*[\\r\\n]+"
        . "|\\s+(?!\\S)"
        . "|\\s+/u";

    /** @var list<string> */
    private array $tokens = [];
    /** @var array<string, int> */
    private array $tokenIds = [];
    /** @var array<string, int> */
    private array $mergeRanks = [];
    /** @var array<string, int> */
    private array $specialIds = [];
    /** @var array<int, string> */
    private array $byteToChar = [];
    /** @var array<string, int> */
    private array $charToByte = [];

    private int $bosToken;
    private int $eosToken;
    private int $eotToken;
    private bool $addBos;
    private bool $addEos;
    private string $decodeBuffer = '';

    public function __construct(GgufFile $gguf)
    {
        $model = $gguf->metadataString('tokenizer.ggml.model');
        if ($model !== 'gpt2') {
            throw new RuntimeException(
                "GGUF BPE tokenizer expected model gpt2, found {$model}.",
            );
        }

        foreach ($gguf->metadataArray('tokenizer.ggml.tokens') as $id => $token) {
            if (!is_string($token)) {
                throw new RuntimeException('tokenizer.ggml.tokens must contain strings.');
            }
            $this->tokens[] = $token;
            $this->tokenIds[$token] = $id;
        }

        $types = $gguf->hasMetadata('tokenizer.ggml.token_type')
            ? $gguf->metadataArray('tokenizer.ggml.token_type')
            : array_fill(0, count($this->tokens), 1);
        if (count($types) !== count($this->tokens)) {
            throw new RuntimeException('Tokenizer token/type array lengths differ.');
        }
        foreach ($types as $id => $type) {
            $token = $this->tokens[$id];
            if (
                (int) $type === 3
                || ((int) $type === 4
                    && str_starts_with($token, '<|')
                    && str_ends_with($token, '|>'))
            ) {
                $this->specialIds[$token] = $id;
            }
        }

        foreach ($gguf->metadataArray('tokenizer.ggml.merges') as $rank => $merge) {
            if (!is_string($merge) || !str_contains($merge, ' ')) {
                throw new RuntimeException('Invalid tokenizer.ggml.merges entry.');
            }
            [$left, $right] = explode(' ', $merge, 2);
            $this->mergeRanks[self::pairKey($left, $right)] = $rank;
        }

        $this->bosToken = $gguf->metadataInt(
            'tokenizer.ggml.bos_token_id',
            $this->tokenIds['<|begin_of_text|>'] ?? 128000,
        );
        $this->eosToken = $gguf->metadataInt(
            'tokenizer.ggml.eos_token_id',
            $this->tokenIds['<|end_of_text|>'] ?? 128001,
        );
        $this->eotToken = $gguf->hasMetadata('tokenizer.ggml.eot_token_id')
            ? $gguf->metadataInt('tokenizer.ggml.eot_token_id')
            : ($this->tokenIds['<|eot_id|>'] ?? $this->eosToken);
        $this->addBos = $gguf->metadataBool('tokenizer.ggml.add_bos_token', true);
        $this->addEos = $gguf->metadataBool('tokenizer.ggml.add_eos_token', false);

        $fallbackOffset = 0;
        for ($byte = 0; $byte <= 255; $byte++) {
            $visible = ($byte >= 33 && $byte <= 126)
                || ($byte >= 161 && $byte <= 172)
                || ($byte >= 174 && $byte <= 255);
            $codepoint = $visible ? $byte : 256 + $fallbackOffset++;
            $character = self::utf8Character($codepoint);
            $this->byteToChar[$byte] = $character;
            $this->charToByte[$character] = $byte;
        }

        foreach ([$this->bosToken, $this->eosToken, $this->eotToken] as $id) {
            if (!isset($this->tokens[$id])) {
                throw new RuntimeException("Tokenizer special ID is out of range: {$id}");
            }
        }
    }

    /** @return list<int> */
    public function encode(
        string $text,
        bool $bos = true,
        bool $eos = false,
        bool $parseSpecial = false,
    ): array {
        $output = [];
        if ($bos && $this->addBos) {
            $output[] = $this->bosToken;
        }
        if ($parseSpecial) {
            $this->encodeWithSpecials($text, $output);
        } else {
            $this->encodeOrdinary($text, $output);
        }
        if ($eos || $this->addEos) {
            $output[] = $this->eosToken;
        }
        return $output;
    }

    public function decode(int $previousToken, int $token): string
    {
        $piece = $this->tokens[$token]
            ?? throw new RuntimeException("Token is out of range: {$token}");
        if (isset($this->specialIds[$piece])) {
            return '';
        }
        $characters = preg_split('//u', $piece, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new RuntimeException('Tokenizer token contains invalid UTF-8.');
        }
        $bytes = '';
        foreach ($characters as $character) {
            $byte = $this->charToByte[$character] ?? null;
            if ($byte === null) {
                throw new RuntimeException(
                    'BPE token contains a character outside the byte alphabet.',
                );
            }
            $bytes .= chr($byte);
        }
        $this->decodeBuffer .= $bytes;
        if (preg_match('//u', $this->decodeBuffer) !== 1) {
            return '';
        }
        $decoded = $this->decodeBuffer;
        $this->decodeBuffer = '';
        return $decoded;
    }

    public function printable(string $piece): string
    {
        if (strlen($piece) !== 1) {
            return $piece;
        }
        $byte = ord($piece);
        return $byte >= 32 || in_array($byte, [9, 10, 13], true) ? $piece : '';
    }

    public function isStopToken(int $token): bool
    {
        return in_array($token, [
            $this->bosToken,
            $this->eosToken,
            $this->eotToken,
        ], true);
    }

    public function resetDecoder(): void
    {
        $this->decodeBuffer = '';
    }

    /** @param list<int> $output */
    private function encodeWithSpecials(string $text, array &$output): void
    {
        $offset = 0;
        $length = strlen($text);
        while ($offset < $length) {
            $bestPosition = null;
            $bestToken = null;
            $bestId = null;
            foreach ($this->specialIds as $special => $id) {
                $position = strpos($text, $special, $offset);
                if (
                    $position !== false
                    && (
                        $bestPosition === null
                        || $position < $bestPosition
                        || ($position === $bestPosition
                            && strlen($special) > strlen((string) $bestToken))
                    )
                ) {
                    $bestPosition = $position;
                    $bestToken = $special;
                    $bestId = $id;
                }
            }
            if ($bestPosition === null || $bestToken === null || $bestId === null) {
                $this->encodeOrdinary(substr($text, $offset), $output);
                return;
            }
            if ($bestPosition > $offset) {
                $this->encodeOrdinary(
                    substr($text, $offset, $bestPosition - $offset),
                    $output,
                );
            }
            $output[] = $bestId;
            $offset = $bestPosition + strlen($bestToken);
        }
    }

    /** @param list<int> $output */
    private function encodeOrdinary(string $text, array &$output): void
    {
        if ($text === '') {
            return;
        }
        if (preg_match_all(self::PRETOKEN_PATTERN, $text, $matches) === false) {
            throw new RuntimeException('Llama 3 pre-tokenization failed.');
        }
        $segments = $matches[0] ?? [];
        if (implode('', $segments) !== $text) {
            throw new RuntimeException('Llama 3 pre-tokenizer did not cover the input.');
        }
        foreach ($segments as $segment) {
            $this->encodeSegment($segment, $output);
        }
    }

    /** @param list<int> $output */
    private function encodeSegment(string $segment, array &$output): void
    {
        $symbols = [];
        foreach (unpack('C*', $segment) as $byte) {
            $symbols[] = $this->byteToChar[$byte];
        }
        while (count($symbols) > 1) {
            $bestRank = PHP_INT_MAX;
            $bestLeft = null;
            $bestRight = null;
            for ($i = 0, $last = count($symbols) - 1; $i < $last; $i++) {
                $rank = $this->mergeRanks[
                    self::pairKey($symbols[$i], $symbols[$i + 1])
                ] ?? null;
                if ($rank !== null && $rank < $bestRank) {
                    $bestRank = $rank;
                    $bestLeft = $symbols[$i];
                    $bestRight = $symbols[$i + 1];
                }
            }
            if ($bestLeft === null || $bestRight === null) {
                break;
            }
            $merged = [];
            for ($i = 0, $count = count($symbols); $i < $count;) {
                if (
                    $i + 1 < $count
                    && $symbols[$i] === $bestLeft
                    && $symbols[$i + 1] === $bestRight
                ) {
                    $merged[] = $bestLeft . $bestRight;
                    $i += 2;
                } else {
                    $merged[] = $symbols[$i++];
                }
            }
            $symbols = $merged;
        }
        foreach ($symbols as $symbol) {
            $id = $this->tokenIds[$symbol] ?? null;
            if ($id === null) {
                throw new RuntimeException(
                    'BPE symbol is missing from tokenizer.ggml.tokens.',
                );
            }
            $output[] = $id;
        }
    }

    private static function pairKey(string $left, string $right): string
    {
        return $left . "\0" . $right;
    }

    private static function utf8Character(int $codepoint): string
    {
        if ($codepoint <= 0x7f) {
            return chr($codepoint);
        }
        if ($codepoint <= 0x7ff) {
            return chr(0xc0 | ($codepoint >> 6))
                . chr(0x80 | ($codepoint & 0x3f));
        }
        return chr(0xe0 | ($codepoint >> 12))
            . chr(0x80 | (($codepoint >> 6) & 0x3f))
            . chr(0x80 | ($codepoint & 0x3f));
    }
}
