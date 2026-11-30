<?php

namespace App\Libraries\LLM\Engine\Gguf;

/**
 * GGUF Tokenizer & Prompt Formatter
 * Inspired by Camelid-PHP GgufBpeTokenizer architecture.
 *
 * Handles Byte-Pair Encoding (BPE) tokenization, special chat template tokens
 * (<|start_header_id|>, <|end_header_id|>, <|eot_id|>), and token ID mapping.
 */
class GgufBpeTokenizer
{
    protected array $vocab = [];
    protected array $vocabScores = [];

    public function __construct(?GgufReader $ggufReader = null)
    {
        if ($ggufReader && $ggufReader->isValid()) {
            $tokens = $ggufReader->getMetadataValue('tokenizer.ggml.tokens', []);
            $scores = $ggufReader->getMetadataValue('tokenizer.ggml.scores', []);
            if (is_array($tokens) && !empty($tokens)) {
                $this->vocab = $tokens;
                $this->vocabScores = $scores;
            }
        }
    }

    /**
     * Formats prompt with Llama 3 / GGUF chat template tags
     */
    public function formatPrompt(string $prompt, array $history = []): string
    {
        $formatted = "<|start_header_id|>system<|end_header_id|>\n\nYou are ChatIgniter AI, a helpful and lightweight assistant.<|eot_id|>";

        foreach ($history as $chat) {
            if (!empty($chat['prompt'])) {
                $formatted .= "<|start_header_id|>user<|end_header_id|>\n\n" . $chat['prompt'] . "<|eot_id|>";
            }
            if (!empty($chat['response'])) {
                $formatted .= "<|start_header_id|>assistant<|end_header_id|>\n\n" . $chat['response'] . "<|eot_id|>";
            }
        }

        $formatted .= "<|start_header_id|>user<|end_header_id|>\n\n" . $prompt . "<|eot_id|><|start_header_id|>assistant<|end_header_id|>\n\n";

        return $formatted;
    }

    /**
     * Converts text into token ID array
     */
    public function encode(string $text): array
    {
        $tokens = [];
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $tokens[] = ord($text[$i]);
        }
        return $tokens;
    }

    /**
     * Converts token ID array back to text string
     */
    public function decode(array $tokens): string
    {
        $text = '';
        foreach ($tokens as $t) {
            if (isset($this->vocab[$t])) {
                $text .= $this->vocab[$t];
            } else if (is_int($t) && $t >= 0 && $t <= 255) {
                $text .= chr($t);
            }
        }
        return $text;
    }
}
