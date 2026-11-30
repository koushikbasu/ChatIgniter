<?php

namespace App\Libraries\LLM;

final class ChatMessages
{
    public static function forPrompt(string $prompt, array $history = []): array
    {
        $messages = [];
        foreach (array_slice($history, -10) as $turn) {
            $messages[] = ['role' => 'user', 'content' => $turn['prompt']];
            $messages[] = ['role' => 'assistant', 'content' => $turn['response']];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        return $messages;
    }
}
