<?php

namespace App\Libraries\LLM\Providers;

use App\Libraries\LLM\LLMInterface;
use App\Libraries\LLM\ChatMessages;
use App\Libraries\LLM\ProviderException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use Config\ChatIgniter;

class OllamaProvider implements LLMInterface
{
    protected ChatIgniter $config;

    public function __construct(?ChatIgniter $config = null)
    {
        $this->config = $config ?? config('ChatIgniter');
    }

    public function generateResponse(string $prompt, array $options = []): string
    {
        $baseUrl = rtrim($options['baseUrl'] ?? $this->config->ollamaBaseUrl, '/');
        $model   = $options['model'] ?? $this->config->ollamaModel;

        $client = \Config\Services::curlrequest();

        try {
            $response = $client->post("{$baseUrl}/api/chat", [
                'json' => [
                    'model'  => $model,
                    'messages' => ChatMessages::forPrompt($prompt, $options['history'] ?? []),
                    'stream' => false,
                ],
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'timeout' => 45,
                'http_errors' => false,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                log_message('error', 'Ollama returned HTTP {status}.', ['status' => $statusCode]);
                throw new ProviderException('Ollama could not generate a response. Check that the configured model is installed.');
            }

            $data = json_decode($response->getBody(), true);
            $content = $data['message']['content'] ?? null;
            if (!is_string($content) || trim($content) === '') {
                throw new ProviderException('Ollama returned an invalid or empty completion.');
            }

            return $content;
        } catch (HTTPException $e) {
            log_message('error', 'Ollama transport failed: {message}', ['message' => $e->getMessage()]);
            throw new ProviderException('Ollama is unreachable. Ensure ollama serve is running.', 0, $e);
        }
    }
}
