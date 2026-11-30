<?php

namespace App\Services;

use App\Models\ChatModel;
use App\Models\UsageLogModel;
use App\Libraries\LLM\LLMFactory;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\ChatIgniter;

class ChatService
{
    protected ChatModel $chatModel;
    protected UsageLogModel $usageLogModel;
    protected ChatIgniter $config;

    public function __construct()
    {
        $this->chatModel      = new ChatModel();
        $this->usageLogModel = new UsageLogModel();
        $this->config        = config('ChatIgniter');
    }

    /**
     * Perform web search using WebIqWebSearchTool
     */
    public function searchWeb(string $query): string
    {
        $searchTool = new \App\Libraries\LLM\Engine\WebIQ\Tools\WebIqWebSearchTool();
        return $searchTool->execute(['query' => $query]);
    }

    /**
     * Check if guest/user has reached rate/query limit
     */
    public function canExecuteQuery(string $identifier, bool $isLoggedIn): bool
    {
        if ($isLoggedIn) {
            return true; // Logged in users get unlimited or higher quota
        }

        $usage = $this->usageLogModel->where('identifier', $identifier)->first();
        return ($usage['query_count'] ?? 0) < $this->config->guestQueryLimit;
    }

    /**
     * Increment usage counter for guest/user
     */
    public function incrementUsage(string $identifier, bool $isLoggedIn): void
    {
        $usage = $this->usageLogModel->where('identifier', $identifier)->first();

        if ($usage) {
            $this->usageLogModel->update($usage['id'], [
                'query_count' => $usage['query_count'] + 1,
            ]);
        } else {
            $this->usageLogModel->insert([
                'identifier'  => $identifier,
                'is_guest'    => $isLoggedIn ? 0 : 1,
                'query_count' => 1,
            ]);
        }
    }

    /**
     * Send prompt to selected provider and save chat record with conversation_id
     */
    public function processPrompt(string $prompt, ?int $userId, string $sessionId, string $providerName, ?string $conversationId = null): array
    {
        $conversationId = $this->resolveConversationId($conversationId, $userId, $sessionId);

        // 2. Fetch past turn context for this conversation thread
        $pastTurns = $this->getConversationThread($conversationId, $userId, $sessionId);

        $historyContext = [];
        foreach ($pastTurns as $turn) {
            $historyContext[] = [
                'prompt'   => $turn['prompt'],
                'response' => $turn['response'],
            ];
        }

        // 3. Generate response with multi-turn memory options
        $provider = LLMFactory::create($providerName);
        $responseText = $provider->generateResponse($prompt, [
            'history' => $historyContext,
        ]);

        // 4. Save record into database
        $chatId = $this->chatModel->insert([
            'user_id'         => $userId,
            'conversation_id' => $conversationId,
            'session_id'      => $sessionId,
            'prompt'          => $prompt,
            'response'        => $responseText,
            'provider'        => $providerName,
            'model'           => match ($providerName) {
                'huggingface' => $this->config->huggingFaceModel,
                'ollama' => $this->config->ollamaModel,
                'native_php' => $this->config->nativePhpModel,
                default => $this->config->openRouterModel,
            },
        ]);
        if ($chatId === false) {
            throw new \RuntimeException('Could not save the generated chat turn.');
        }

        return [
            'id'              => $chatId,
            'conversation_id' => $conversationId,
            'prompt'          => $prompt,
            'response'        => $responseText,
            'provider'        => $providerName,
            'created_at'      => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Save chat record generated on the client side
     */
    public function saveClientTurn(string $prompt, string $responseText, ?int $userId, string $sessionId, string $providerName, ?string $conversationId = null): array
    {
        if ($providerName !== 'local_js') {
            throw new \InvalidArgumentException('Only local_js responses may be saved by the client.');
        }
        $conversationId = $this->resolveConversationId($conversationId, $userId, $sessionId);

        $chatId = $this->chatModel->insert([
            'user_id'         => $userId,
            'conversation_id' => $conversationId,
            'session_id'      => $sessionId,
            'prompt'          => $prompt,
            'response'        => $responseText,
            'provider'        => $providerName,
            'model'           => $this->config->webgpuModel,
        ]);
        if ($chatId === false) {
            throw new \RuntimeException('Could not save the browser-generated chat turn.');
        }

        return [
            'id'              => $chatId,
            'conversation_id' => $conversationId,
            'prompt'          => $prompt,
            'response'        => $responseText,
            'provider'        => $providerName,
            'created_at'      => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Fetch conversation thread sessions for sidebar list
     */
    public function getConversations(?int $userId, string $sessionId): array
    {
        $conversations = [];
        foreach ($this->getHistory($userId, $sessionId) as $chat) {
            $id = $chat['conversation_id'] ?: 'legacy_' . $chat['id'];
            $conversations[$id] ??= [
                'conversation_id' => $id,
                'title' => $chat['prompt'],
                'provider' => $chat['provider'],
                'created_at' => $chat['created_at'],
            ];
            $conversations[$id]['max_id'] = $chat['id'];
        }
        $results = array_values($conversations);
        usort($results, static fn (array $a, array $b): int => $b['max_id'] <=> $a['max_id']);

        return $results;
    }

    /**
     * Fetch full messages for a specific conversation thread
     */
    public function getConversationThread(string $conversationId, ?int $userId, string $sessionId): array
    {
        if (str_starts_with($conversationId, 'legacy_')) {
            $legacyId = substr($conversationId, 7);
            if (!ctype_digit($legacyId)) {
                return [];
            }
            return $this->ownedChats($userId, $sessionId)
                ->where('id', (int) $legacyId)->get()->getResultArray();
        }

        return $this->ownedChats($userId, $sessionId)
            ->where('conversation_id', $conversationId)
            ->orderBy('id', 'ASC')->get()->getResultArray();
    }

    /**
     * Fetch all chat history for export
     */
    public function getHistory(?int $userId, string $sessionId): array
    {
        return $this->ownedChats($userId, $sessionId)
            ->orderBy('id', 'ASC')->get()->getResultArray();
    }

    private function ownedChats(?int $userId, string $sessionId): BaseBuilder
    {
        $builder = $this->chatModel->builder();
        if ($userId !== null) {
            return $builder->where('user_id', $userId);
        }

        return $builder->where('user_id', null)->where('session_id', $sessionId);
    }

    private function resolveConversationId(?string $conversationId, ?int $userId, string $sessionId): string
    {
        if ($conversationId === null || $conversationId === '') {
            return 'conv_' . bin2hex(random_bytes(16));
        }

        $thread = $this->getConversationThread($conversationId, $userId, $sessionId);
        if ($thread === []) {
            throw PageNotFoundException::forPageNotFound('Conversation not found.');
        }

        if (str_starts_with($conversationId, 'legacy_')) {
            $conversationId = $thread[0]['conversation_id'] ?: 'conv_' . bin2hex(random_bytes(16));
            if (!$this->chatModel->update($thread[0]['id'], ['conversation_id' => $conversationId])) {
                throw new \RuntimeException('Could not continue the legacy conversation.');
            }
        }

        return $conversationId;
    }
}
