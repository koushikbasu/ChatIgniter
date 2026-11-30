<?php

namespace App\Libraries\LLM\Engine\WebIQ\Tools;

/**
 * WebIQ Web Search Tool
 *
 * Provides web search capability using Wikipedia's public JSON API.
 * Falls back to a DuckDuckGo instant-answer scrape if Wikipedia has no result.
 *
 * Adapted from:
 *  - datapizza-ai-php/datapizza/tools/wikipedia_search.php
 *  - datapizza-ai-php/datapizza/tools/duckduckgo_search.php
 *
 * No API key required — uses public endpoints only.
 *
 * Usage by agent:
 *   Action: web_search
 *   Input: {"query": "Who invented the telephone?"}
 *   Observation: Alexander Graham Bell is credited as the inventor...
 */
class WebIqWebSearchTool extends WebIqBaseTool
{
    private int $timeout;

    public function __construct(int $timeout = 10)
    {
        $this->name        = 'web_search';
        $this->description = 'Search the web for factual information using Wikipedia. Input: {"query": "topic to search for"}';
        $this->timeout     = $timeout;
    }

    public function execute(array $params = []): string
    {
        $query = trim($params['query'] ?? '');

        if ($query === '') {
            return 'Error: No search query provided. Example: {"query": "Python programming language"}';
        }

        // Try Wikipedia first (most reliable, structured)
        $result = $this->searchWikipedia($query);
        if ($result !== null) {
            return $result;
        }

        // Fallback: DuckDuckGo instant answer
        $result = $this->searchDuckDuckGo($query);
        if ($result !== null) {
            return $result;
        }

        return "No results found for '{$query}'. Try a more specific query.";
    }

    public function getParametersSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'query' => [
                    'type'        => 'string',
                    'description' => 'Search query to look up on Wikipedia or DuckDuckGo',
                ],
            ],
            'required' => ['query'],
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private search backends
    // ──────────────────────────────────────────────────────────────────────────

    private function searchWikipedia(string $query): ?string
    {
        $url = 'https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($query);

        $response = $this->httpGet($url);
        if ($response === null) {
            return null;
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return null;
        }

        // Wikipedia returns 404-style responses as JSON with "type": "https://mediawiki.org/wiki/HyperSwitch/errors/not_found"
        if (isset($data['type']) && str_contains($data['type'], 'not_found')) {
            return null;
        }

        $extract = $data['extract'] ?? null;
        $title   = $data['title']   ?? $query;

        if (empty($extract)) {
            return null;
        }

        // Truncate to ~600 chars to keep context manageable
        if (strlen($extract) > 600) {
            $extract = substr($extract, 0, 597) . '…';
        }

        return "**{$title}** (Wikipedia):\n{$extract}";
    }

    private function searchDuckDuckGo(string $query): ?string
    {
        $url = 'https://api.duckduckgo.com/?q=' . rawurlencode($query) . '&format=json&no_redirect=1&no_html=1';

        $response = $this->httpGet($url);
        if ($response === null) {
            return null;
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return null;
        }

        // DuckDuckGo instant answer
        $abstract = $data['AbstractText'] ?? '';
        $source   = $data['AbstractSource'] ?? 'DuckDuckGo';

        if (!empty($abstract)) {
            return "**{$source}**: {$abstract}";
        }

        // Try related topics
        $related = $data['RelatedTopics'][0]['Text'] ?? null;
        if (!empty($related)) {
            return "Related: {$related}";
        }

        return null;
    }

    private function httpGet(string $url): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_USERAGENT      => 'ChatIgniter/WebIQ (https://github.com/ChatIgniter)',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false || !empty($error)) {
            log_message('warning', "[WebIqWebSearchTool] HTTP GET failed for {$url}: {$error}");
            return null;
        }

        return (string) $response;
    }
}
