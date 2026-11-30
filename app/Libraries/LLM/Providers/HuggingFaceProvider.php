<?php

namespace App\Libraries\LLM\Providers;

use App\Libraries\LLM\LLMInterface;
use App\Libraries\LLM\ChatMessages;
use App\Libraries\LLM\ProviderException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use Config\ChatIgniter;

class HuggingFaceProvider implements LLMInterface
{
    protected ChatIgniter $config;

    public function __construct(?ChatIgniter $config = null)
    {
        $this->config = $config ?? (function_exists('config') ? config('ChatIgniter') : new ChatIgniter());
    }

    public function generateResponse(string $prompt, array $options = []): string
    {
        $apiKey = $options['apiKey'] ?? $this->config->huggingFaceApiKey;
        $model  = $options['model'] ?? $this->config->huggingFaceModel;

        if (empty($apiKey)) {
            throw new ProviderException('Hugging Face is not configured. Set HUGGINGFACE_API_KEY or choose another provider.');
        }

        $client = \Config\Services::curlrequest();

        try {
            $url = "https://router.huggingface.co/v1/chat/completions";
            $response = $client->post($url, [
                'json' => [
                    'model'    => $model,
                    'messages' => ChatMessages::forPrompt($prompt, $options['history'] ?? []),
                    'max_tokens' => 512,
                ],
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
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

            log_message('error', 'Hugging Face returned HTTP {status} or an invalid completion.', ['status' => $statusCode]);
            throw new ProviderException('Hugging Face could not generate a response. Check the configured model, credentials, and provider quota.');
        } catch (HTTPException $e) {
            log_message('error', 'Hugging Face transport failed: {message}', ['message' => $e->getMessage()]);
            throw new ProviderException('Hugging Face is unreachable. Please try again later.', 0, $e);
        }
    }
}
