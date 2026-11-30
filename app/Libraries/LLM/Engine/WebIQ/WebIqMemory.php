<?php

namespace App\Libraries\LLM\Engine\WebIQ;

/**
 * WebIQ Conversation Memory Manager
 *
 * Adapts the datapizza-ai-php conversation_memory.php pattern to use
 * ChatIgniter's existing SQLite `chats` table rather than flat JSON files.
 *
 * Provides OpenAI-compatible [{role, content}] message arrays for injecting
 * into LLM API calls as conversation history.
 *
 * Why DB-backed (not files like datapizza)?
 * - Multi-user support (each conversation_id is isolated)
 * - Already stored by ChatController — no duplication
 * - Easy to query, filter, paginate
 */
class WebIqMemory
{
    /**
     * Get conversation history as an OpenAI-compatible message array.
     *
     * @param string $conversationId  The conversation UUID/ID
     * @param int    $limit           Maximum number of turns (user+assistant pairs) to return
     * @param string $systemPrompt    Optional system prompt to prepend
     * @return array  [{role: 'system'|'user'|'assistant', content: string}, ...]
     */
    public static function getContext(
        string $conversationId,
        int    $limit        = 10,
        string $systemPrompt = ''
    ): array {
        $messages = [];

        if (!empty($systemPrompt)) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        $turns = self::loadTurns($conversationId, $limit);

        foreach ($turns as $turn) {
            if (!empty($turn['prompt'])) {
                $messages[] = ['role' => 'user', 'content' => $turn['prompt']];
            }
            if (!empty($turn['response'])) {
                // Strip the "🤖 **WebIQ...**: \n\n" prefix if present in stored responses
                $response   = self::stripEnginePrefix($turn['response']);
                $messages[] = ['role' => 'assistant', 'content' => $response];
            }
        }

        return $messages;
    }

    /**
     * Count messages in a conversation.
     */
    public static function getStats(string $conversationId): array
    {
        $turns = self::loadTurns($conversationId, 9999);
        return [
            'exists'        => count($turns) > 0,
            'message_count' => count($turns) * 2,  // user + assistant per turn
            'turns'         => count($turns),
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Load the last $limit turns from the `chats` table for a conversation_id.
     *
     * @return array<array{prompt: string, response: string}>
     */
    private static function loadTurns(string $conversationId, int $limit): array
    {
        if (!function_exists('db_connect')) {
            return [];
        }

        try {
            $db = db_connect();
            $rows = $db->table('chats')
                ->select('prompt, response')
                ->where('conversation_id', $conversationId)
                ->orderBy('id', 'ASC')
                ->limit($limit)
                ->get()
                ->getResultArray();

            return $rows ?: [];
        } catch (\Throwable $e) {
            log_message('warning', '[WebIqMemory] DB error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Strip the "🤖 **Provider Name**: \n\n" prefix that our engines add to responses.
     * We strip this so LLMs don't see it in the conversation history.
     */
    private static function stripEnginePrefix(string $response): string
    {
        // Remove "🤖 **...**:\n\n" prefix (engine label)
        $cleaned = preg_replace('/^🤖\s+\*\*[^*]+\*\*:\s*\n+/u', '', $response);
        return $cleaned ?? $response;
    }
}
