<?php

namespace App\Libraries\LLM\Engine\WebIQ;

/**
 * WebIQ Universal PHP HTTP API Client
 * Inspired by Datapizza-AI PHP `dpz_call.php` architecture.
 *
 * Supports multiple AI providers with provider-specific authentication
 * patterns, retry logic, and GET/POST methods.
 *
 * Works on any PHP 7.4+ server (no Composer dependencies required).
 *
 * Supported providers and their auth patterns:
 *  - openrouter / openai / deepseek / huggingface : Bearer token header
 *  - anthropic                                     : x-api-key header
 *  - google / gemini                               : ?key= URL parameter
 *  - ollama                                        : no auth (local)
 */
class WebIqClient
{
    /** @var array<string, string> Default base URLs keyed by provider slug */
    private static array $baseUrls = [
        'openai'      => 'https://api.openai.com',
        'openrouter'  => 'https://openrouter.ai/api',
        'anthropic'   => 'https://api.anthropic.com',
        'deepseek'    => 'https://api.deepseek.com',
        'google'      => 'https://generativelanguage.googleapis.com',
        'gemini'      => 'https://generativelanguage.googleapis.com',
        'huggingface' => 'https://api-inference.huggingface.co',
        'ollama'      => 'http://localhost:11434',
    ];

    /**
     * Execute an HTTP request (POST by default) with provider-aware authentication.
     *
     * @param string      $url       Full URL or endpoint path
     * @param array       $payload   JSON-serialisable request body
     * @param array       $headers   Additional HTTP headers
     * @param int         $timeout   cURL timeout in seconds
     * @param string      $method    'POST' or 'GET'
     * @param bool        $binary    True for binary (audio/image) responses
     * @param int         $retries   Number of retry attempts on transient failure
     * @return array{success: bool, status: int, error: ?string, data: mixed, raw: string}
     */
    public static function request(
        string $url,
        array  $payload   = [],
        array  $headers   = [],
        int    $timeout   = 60,
        string $method    = 'POST',
        bool   $binary    = false,
        int    $retries   = 2
    ): array {
        $attempt = 0;
        $lastResult = [];

        while ($attempt <= $retries) {
            $lastResult = self::doRequest($url, $payload, $headers, $timeout, $method, $binary);

            // Retry only on transient network/server errors (5xx or curl failure)
            if ($lastResult['success'] || ($lastResult['status'] >= 400 && $lastResult['status'] < 500)) {
                break;
            }

            $attempt++;
            if ($attempt <= $retries) {
                usleep(500_000 * $attempt); // 0.5s, 1.0s backoff
            }
        }

        return $lastResult;
    }

    /**
     * Build a provider-aware request. Resolves provider → base URL → auth headers.
     *
     * @param string      $provider  Provider slug (openrouter, anthropic, google, …)
     * @param string      $endpoint  API endpoint path, e.g. '/v1/chat/completions'
     * @param array       $payload   JSON body
     * @param string|null $apiKey    API key (if null, reads from env)
     * @param int         $timeout   cURL timeout
     * @param string      $method    HTTP method
     * @return array{success: bool, status: int, error: ?string, data: mixed, raw: string}
     */
    public static function callProvider(
        string  $provider,
        string  $endpoint,
        array   $payload   = [],
        ?string $apiKey    = null,
        int     $timeout   = 60,
        string  $method    = 'POST'
    ): array {
        $provider = strtolower($provider);
        $baseUrl  = self::$baseUrls[$provider] ?? null;

        if ($baseUrl === null) {
            return self::errorResponse("Unknown provider '{$provider}'");
        }

        $url     = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');
        $headers = ['Content-Type: application/json', 'Accept: application/json'];

        // Provider-specific authentication
        switch ($provider) {
            case 'anthropic':
                if ($apiKey) {
                    $headers[] = "x-api-key: {$apiKey}";
                    $headers[] = 'anthropic-version: 2023-06-01';
                }
                break;

            case 'google':
            case 'gemini':
                if ($apiKey) {
                    $sep  = strpos($url, '?') !== false ? '&' : '?';
                    $url .= "{$sep}key={$apiKey}";
                }
                break;

            case 'ollama':
                // Local — no auth needed
                break;

            default:
                // OpenAI-compatible: Bearer token (openrouter, openai, deepseek, huggingface…)
                if ($apiKey) {
                    $headers[] = "Authorization: Bearer {$apiKey}";
                }
                break;
        }

        return self::request($url, $payload, $headers, $timeout, $method);
    }

    /**
     * Check if a provider API is reachable (HEAD/GET ping, no exception thrown).
     *
     * @param string $provider  Provider slug
     * @param string $pingPath  Endpoint to probe, e.g. '/api/tags' for Ollama
     */
    public static function isProviderAvailable(string $provider, string $pingPath = '/'): bool
    {
        $provider = strtolower($provider);
        $baseUrl  = self::$baseUrls[$provider] ?? null;

        if ($baseUrl === null) {
            return false;
        }

        try {
            $url = rtrim($baseUrl, '/') . '/' . ltrim($pingPath, '/');
            $ch  = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_NOBODY         => true,   // HEAD request
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $code > 0 && $code < 500;
        } catch (\Throwable $e) {
            return false;
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ──────────────────────────────────────────────────────────────────────────

    private static function doRequest(
        string $url,
        array  $payload,
        array  $headers,
        int    $timeout,
        string $method,
        bool   $binary
    ): array {
        $defaultHeaders = ['Content-Type: application/json', 'Accept: application/json'];
        $finalHeaders   = array_values(array_unique(array_merge($defaultHeaders, $headers)));

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $binary ? max($timeout, 120) : $timeout,
            CURLOPT_HTTPHEADER     => $finalHeaders,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        } elseif (strtoupper($method) === 'GET') {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        }

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return self::errorResponse("cURL error: {$curlErr}", 0);
        }

        if ($binary) {
            return [
                'success' => $httpCode >= 200 && $httpCode < 300,
                'status'  => $httpCode,
                'error'   => $httpCode >= 400 ? "HTTP {$httpCode}" : null,
                'data'    => $response,
                'raw'     => '',
            ];
        }

        $decoded = json_decode($response, true);

        $errorMsg = null;
        if ($httpCode >= 400) {
            $errorMsg = $decoded['error']['message']
                ?? $decoded['message']
                ?? $decoded['detail']
                ?? "HTTP Error {$httpCode}";
        }

        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'status'  => $httpCode,
            'error'   => $errorMsg,
            'data'    => $decoded,
            'raw'     => $response,
        ];
    }

    private static function errorResponse(string $message, int $status = 0): array
    {
        return [
            'success' => false,
            'status'  => $status,
            'error'   => $message,
            'data'    => null,
            'raw'     => '',
        ];
    }
}
