<?php

namespace App\Libraries\LLM\Providers;

use App\Libraries\LLM\LLMInterface;
use App\Libraries\LLM\ChatMessages;
use App\Libraries\LLM\ProviderException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use Config\ChatIgniter;

class OpenRouterProvider implements LLMInterface
{
    protected ChatIgniter $config;

    public function __construct(?ChatIgniter $config = null)
    {
        $this->config = $config ?? (function_exists('config') ? config('ChatIgniter') : new ChatIgniter());
    }

    public function generateResponse(string $prompt, array $options = []): string
    {
        $apiKey = $options['apiKey'] ?? $this->config->openRouterApiKey;
        $model  = $options['model'] ?? $this->config->openRouterModel;

        if (empty($apiKey)) {
            throw new ProviderException('OpenRouter is not configured. Set OPENROUTER_API_KEY or choose another provider.');
        }

        $client = \Config\Services::curlrequest();

        try {
            $response = $client->post('https://openrouter.ai/api/v1/chat/completions', [
                'json' => [
                    'model'    => $model,
                    'messages' => ChatMessages::forPrompt($prompt, $options['history'] ?? []),
                ],
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                    'HTTP-Referer'  => base_url(),
                    'X-Title'       => 'ChatIgniter',
                ],
                'timeout'     => 30,
                'http_errors' => false,
            ]);

            $statusCode = $response->getStatusCode();
            $data       = json_decode($response->getBody(), true);

            if ($statusCode === 200 && is_string($data['choices'][0]['message']['content'] ?? null)
                && trim($data['choices'][0]['message']['content']) !== '') {
                return $data['choices'][0]['message']['content'];
            }

            log_message('error', 'OpenRouter returned HTTP {status} or an invalid completion.', ['status' => $statusCode]);
            throw new ProviderException('OpenRouter could not generate a response. Check the configured model, credentials, and provider quota.');
        } catch (HTTPException $e) {
            log_message('error', 'OpenRouter transport failed: {message}', ['message' => $e->getMessage()]);
            throw new ProviderException('OpenRouter is unreachable. Please try again later.', 0, $e);
        }
    }
}
