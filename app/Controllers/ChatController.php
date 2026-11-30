<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\ChatService;
use App\Libraries\LLM\ProviderException;

class ChatController extends BaseController
{
    protected ChatService $chatService;

    public function __construct()
    {
        $this->chatService = new ChatService();
    }

    public function index()
    {
        $config = config('ChatIgniter');

        $data = [
            'isLoggedIn'   => session()->get('is_logged_in') ?? false,
            'userName'     => session()->get('user_name') ?? 'Guest',
            'userEmail'    => session()->get('user_email') ?? '',
            'isAdmin'      => in_array(session()->get('user_role'), ['superadmin', 'admin']),
            'isClientSide' => \App\Services\LLMService::isClientSide(),
            'defaultProvider' => $config->defaultProvider,
            'mustChangePassword' => (bool) session()->get('must_change_password'),
            'guestQueryLimit' => $config->guestQueryLimit,
            'webgpuModel'  => $config->webgpuModel ?? 'onnx-community/Qwen2.5-0.5B-Instruct',

            'providers'  => [
                'webiq'       => '🧠 WebIQ (API / Offline Demo)',
                'webiq_metal' => '⚡ WebIQ Metal (Experimental)',
                'local_js'    => '🚀 Transformers.js (Browser WASM)',
                'native_php'  => '🐘 Native PHP GGUF Demo',
                'openrouter'  => '🌐 OpenRouter (Cloud LLMs)',
                'huggingface' => '🤗 Hugging Face (Inference API)',
                'ollama'      => '🦙 Ollama (Local Daemon)',
            ]

        ];

        return view('chat/index', $data);
    }

    public function send()
    {
        $jsonData       = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $prompt         = $this->request->getPost('prompt') ?? $jsonData['prompt'] ?? '';
        $providerName   = $this->request->getPost('provider') ?? $jsonData['provider'] ?? config('ChatIgniter')->defaultProvider;
        $conversationId = $this->request->getPost('conversation_id') ?? $jsonData['conversation_id'] ?? null;

        if (!is_string($prompt) || trim($prompt) === '' || strlen($prompt) > 32000
            || !is_string($providerName) || ($conversationId !== null && !is_string($conversationId))) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Provide a non-empty prompt (up to 32,000 bytes), a provider, and an optional conversation ID as strings.']);
        }

        $isLoggedIn = session()->get('is_logged_in') ?? false;
        $userId     = session()->get('user_id');
        $sessionId  = session_id();
        $identifier = $isLoggedIn ? 'user_' . $userId : 'ip_' . $this->request->getIPAddress();

        if (!$this->chatService->canExecuteQuery($identifier, $isLoggedIn)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'        => 'auth_required',
                'require_login' => true,
                'message'       => 'Guest limit reached. Please log in or create a free account to continue chatting!',
            ]);
        }

        try {
            $result = $this->chatService->processPrompt($prompt, $userId, $sessionId, $providerName, $conversationId);
        } catch (ProviderException $e) {
            return $this->response->setStatusCode(502)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
        $this->chatService->incrementUsage($identifier, $isLoggedIn);

        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $result
        ]);
    }

    public function saveTurn()
    {
        $jsonData        = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $prompt          = $this->request->getPost('prompt') ?? $jsonData['prompt'] ?? '';
        $response        = $this->request->getPost('response') ?? $jsonData['response'] ?? '';
        $providerName    = $this->request->getPost('provider') ?? $jsonData['provider'] ?? 'local_js';
        $conversationId  = $this->request->getPost('conversation_id') ?? $jsonData['conversation_id'] ?? null;

        if (!is_string($prompt) || !is_string($response) || trim($prompt) === '' || trim($response) === ''
            || strlen($prompt) > 32000 || strlen($response) > 128000 || $providerName !== 'local_js'
            || ($conversationId !== null && !is_string($conversationId))) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Provide a prompt (up to 32,000 bytes) and response (up to 128,000 bytes) for local_js, with an optional conversation ID as a string.']);
        }

        $isLoggedIn = session()->get('is_logged_in') ?? false;
        $userId     = session()->get('user_id');
        $sessionId  = session_id();
        $identifier = $isLoggedIn ? 'user_' . $userId : 'ip_' . $this->request->getIPAddress();

        if (!$this->chatService->canExecuteQuery($identifier, $isLoggedIn)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'        => 'auth_required',
                'require_login' => true,
                'message'       => 'Guest limit reached. Please log in or create a free account to continue chatting!',
            ]);
        }

        $result = $this->chatService->saveClientTurn($prompt, $response, $userId, $sessionId, $providerName, $conversationId);
        $this->chatService->incrementUsage($identifier, $isLoggedIn);

        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $result
        ]);
    }

    public function search()
    {
        $jsonData = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $query    = $this->request->getPost('query') ?? $jsonData['query'] ?? '';

        if (!is_string($query) || trim($query) === '' || strlen($query) > 2000) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Provide a non-empty search query of up to 2,000 bytes.']);
        }

        $result = $this->chatService->searchWeb($query);

        return $this->response->setJSON([
            'status' => 'success',
            'query'  => $query,
            'result' => $result,
        ]);
    }

    public function history()
    {
        $userId    = session()->get('user_id');
        $sessionId = session_id();

        $conversations = $this->chatService->getConversations($userId, $sessionId);

        return $this->response->setJSON([
            'status'        => 'success',
            'conversations' => $conversations
        ]);
    }

    public function thread(string $conversationId)
    {
        $userId    = session()->get('user_id');
        $sessionId = session_id();

        $messages = $this->chatService->getConversationThread($conversationId, $userId, $sessionId);

        return $this->response->setJSON([
            'status'   => 'success',
            'messages' => $messages
        ]);
    }

    public function stream()
    {
        $prompt       = $this->request->getPost('prompt') ?? '';
        $providerName = $this->request->getPost('provider') ?? config('ChatIgniter')->defaultProvider;
        if (!is_string($prompt) || trim($prompt) === '' || strlen($prompt) > 32000 || !is_string($providerName)) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Provide a non-empty prompt of up to 32,000 bytes and a provider as strings.']);
        }

        $isLoggedIn = session()->get('is_logged_in') ?? false;
        $userId     = session()->get('user_id');
        $sessionId  = session_id();
        $identifier = $isLoggedIn ? 'user_' . $userId : 'ip_' . $this->request->getIPAddress();

        if (!$this->chatService->canExecuteQuery($identifier, $isLoggedIn)) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'auth_required']);
        }

        try {
            $result = $this->chatService->processPrompt($prompt, $userId, $sessionId, $providerName);
        } catch (ProviderException $e) {
            return $this->response->setStatusCode(502)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
        $this->chatService->incrementUsage($identifier, $isLoggedIn);

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        $words = explode(' ', $result['response']);
        foreach ($words as $word) {
            echo "data: " . json_encode(['chunk' => $word . ' ']) . "\n\n";
            @ob_flush();
            flush();
            usleep(40000);
        }

        echo "data: [DONE]\n\n";
        @ob_flush();
        flush();
        exit;
    }

    public function export()
    {
        $userId    = session()->get('user_id');
        $sessionId = session_id();
        $history   = $this->chatService->getHistory($userId, $sessionId);

        $markdown = "# ChatIgniter Conversation Export\n";
        $markdown .= "Exported on: " . date('Y-m-d H:i:s') . "\n\n---\n\n";

        foreach ($history as $chat) {
            $markdown .= "### 👤 User:\n" . $chat['prompt'] . "\n\n";
            $markdown .= "### 🤖 AI (" . strtoupper($chat['provider']) . "):\n" . $chat['response'] . "\n\n---\n\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/markdown')
            ->setHeader('Content-Disposition', 'attachment; filename="chatigniter_export_' . date('Ymd_His') . '.md"')
            ->setBody($markdown);
    }
}
