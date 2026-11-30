<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use InvalidArgumentException;

final class ChatPrompt
{
    /**
     * @param list<array{role: string, content: string}> $messages
     */
    public static function render(
        array $messages,
        string $format = 'tinyllama',
    ): string
    {
        if ($messages === []) {
            throw new InvalidArgumentException('Chat messages cannot be empty.');
        }

        if (!in_array($format, ['tinyllama', 'llama3'], true)) {
            throw new InvalidArgumentException("Unsupported chat format: {$format}");
        }

        $prompt = '';
        foreach ($messages as $message) {
            if (!is_array($message)) {
                throw new InvalidArgumentException('Each chat message must be an object.');
            }
            $role = trim((string) ($message['role'] ?? ''));
            $content = (string) ($message['content'] ?? '');
            if (!in_array($role, ['system', 'user', 'assistant'], true)) {
                throw new InvalidArgumentException("Unsupported chat role: {$role}");
            }
            $prompt .= $format === 'llama3'
                ? "<|start_header_id|>{$role}<|end_header_id|>\n\n"
                    . "{$content}<|eot_id|>"
                : "<|{$role}|>\n{$content}</s>\n";
        }

        $last = end($messages);
        if (!is_array($last) || trim((string) ($last['role'] ?? '')) !== 'assistant') {
            $prompt .= $format === 'llama3'
                ? "<|start_header_id|>assistant<|end_header_id|>\n\n"
                : "<|assistant|>\n";
        }
        return $prompt;
    }
}
