<?php

namespace App\Libraries\LLM\Providers;

use App\Libraries\LLM\LLMInterface;
use App\Libraries\LLM\ChatMessages;
use App\Libraries\LLM\ProviderException;
use App\Libraries\LLM\Engine\WebIQ\WebIqClient;
use App\Libraries\LLM\Engine\WebIQ\WebIqReActAgent;
use App\Libraries\LLM\Engine\WebIQ\Tools\WebIqCalculatorTool;
use App\Libraries\LLM\Engine\WebIQ\Tools\WebIqDateTimeTool;
use App\Libraries\LLM\Engine\WebIQ\Tools\WebIqWebSearchTool;
use App\Libraries\LLM\Engine\WebIQ\Tools\WebIqRagSearchTool;
use App\Libraries\LLM\Engine\PurePhpLlamaEngine;
use Config\ChatIgniter;

/**
 * WebIQ Provider
 *
 * Orchestrates AI response generation for the "WebIQ Pure PHP" provider option.
 *
 * Priority cascade:
 *   1. API key present + agent enabled → WebIqReActAgent (Thought/Action/Answer loop)
 *   2. API key present, no agent      → Direct OpenRouter API call with conversation history
 *   3. No API key                     → PurePhpLlamaEngine (intent-based offline responses)
 *
 * Conversation history is supplied by the ownership-scoped chat service.
 */
class WebIqProvider implements LLMInterface
{
    protected ChatIgniter $config;

    public function __construct(?ChatIgniter $config = null)
    {
        $this->config = $config ?? (function_exists('config') ? config('ChatIgniter') : new ChatIgniter());
    }

    public function generateResponse(string $prompt, array $options = []): string
    {
        $maxTokens      = (int) ($options['max_tokens'] ?? $this->config->webiqMaxTokens);
        $temperature    = (float) ($options['temperature'] ?? $this->config->webiqTemperature);

        // ── API key check ──────────────────────────────────────────────────────
        $apiKey = $this->config->openRouterApiKey ?? env('OPENROUTER_API_KEY', '');

        if (empty($apiKey)) {
            // No API key → pure PHP intent-based fallback
            $engine = new PurePhpLlamaEngine();
            return "**Offline demo: canned responses, not trained-model inference.**\n\n" . $engine->generate($prompt, $maxTokens, $temperature);
        }

        // ── Load conversation history ──────────────────────────────────────────
        $history = ChatMessages::forPrompt($prompt, $options['history'] ?? []);
        array_pop($history);

        // ── Route: ReAct Agent (opt-in only) → Direct API → PurePhpLlamaEngine
        if ($this->isAgentEnabled()) {
            $agentResult = $this->tryRunReActAgent($prompt, $apiKey, $history, $maxTokens);
            if ($agentResult !== null) {
                return $agentResult;
            }
            // Agent failed — fall through to direct API call
            log_message('info', '[WebIqProvider] Agent failed or disabled, falling back to direct API');
        }

        return $this->callDirectApi($prompt, $apiKey, $history, $maxTokens, $temperature, $options);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // ReAct Agent path
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Attempt to run the ReAct agent. Returns null on any failure so the
     * caller can fall back to the direct API path.
     */
    private function tryRunReActAgent(string $prompt, string $apiKey, array $history, int $maxTokens): ?string
    {
        try {
            $llmUrl = 'https://openrouter.ai/api/v1/chat/completions';
            $model  = $this->config->openRouterModel ?? 'openrouter/auto';

            $agent = new WebIqReActAgent(
                llmUrl: $llmUrl,
                model:  $model,
                apiKey: $apiKey,
                tools:  [
                    new WebIqCalculatorTool(),
                    new WebIqDateTimeTool(),
                    new WebIqWebSearchTool(),
                    new WebIqRagSearchTool(),
                ],
                debug: env('CI_ENVIRONMENT', 'production') === 'development',
            );

            $answer = $agent->run($prompt, $history);

            // If the agent itself signals failure (couldn't connect), fall back
            if (str_contains($answer, "couldn't connect") || str_contains($answer, 'couldn\'t arrive')) {
                return null;
            }

            return "🤖 **WebIQ Agent**:\n\n{$answer}";
        } catch (\Throwable $e) {
            log_message('warning', '[WebIqProvider] ReAct agent exception: ' . $e->getMessage());
            return null;
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Direct API call path
    // ──────────────────────────────────────────────────────────────────────────

    private function callDirectApi(
        string $prompt,
        string $apiKey,
        array  $history,
        int    $maxTokens,
        float  $temperature,
        array  $options
    ): string {
        // Build messages — start with system prompt, then history, then current user message
        $messages = [
            ['role' => 'system', 'content' => 'You are ChatIgniter AI, a helpful and friendly assistant. Be concise and clear.']
        ];

        foreach ($history as $msg) {
            if (isset($msg['role'], $msg['content'])) {
                $messages[] = $msg;
            }
        }

        $messages[] = ['role' => 'user', 'content' => $prompt];

        $result = $this->callOpenRouter($messages, $apiKey, $maxTokens, $temperature, $options);

        if ($result !== null) {
            return $result;
        }

        throw new ProviderException('WebIQ could not reach OpenRouter. Check the configured credentials, model, and quota.');
    }

    private function callOpenRouter(array $messages, string $apiKey, int $maxTokens, float $temperature, array $options): ?string
    {
        $url = 'https://openrouter.ai/api/v1/chat/completions';
        $payload = [
            'model'       => $options['model'] ?? $this->config->openRouterModel ?? 'openrouter/auto',
            'messages'    => $messages,
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
        ];

        $headers  = ['Authorization: Bearer ' . $apiKey];
        $response = WebIqClient::request($url, $payload, $headers, 45);

        if ($response['success'] && !empty($response['data']['choices'][0]['message']['content'])) {
            return $response['data']['choices'][0]['message']['content'];
        }

        log_message('warning', '[WebIqProvider] OpenRouter call failed: ' . ($response['error'] ?? 'unknown'));
        return null;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Config helpers
    // ──────────────────────────────────────────────────────────────────────────

    private function isAgentEnabled(): bool
    {
        // Agent is OPT-IN — only enabled when explicitly set to '1' or 'true'.
        // Default is OFF so chat works even without configuring the feature.
        return $this->config->webiqAgentEnabled;
    }
}
