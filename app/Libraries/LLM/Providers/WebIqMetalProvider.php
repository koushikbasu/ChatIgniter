<?php

namespace App\Libraries\LLM\Providers;

use App\Libraries\LLM\LLMInterface;
use App\Libraries\LLM\Engine\WebIQMetal\WebIqMetalEngine;

/**
 * WebIQ Metal Provider
 *
 * Runs Llama 3.2 or TinyLlama locally on the Mac GPU via Apple Metal and FFI.
 * Adapted from the Camelid-PHP project architecture.
 *
 * Fallback chain:
 *   1. Metal available + model file found → WebIqMetalEngine (GPU inference)
 *   2. Metal unavailable / model missing  → WebIqProvider (cloud API or pure PHP)
 *
 * Platform check is done at request time — safe to deploy on any server.
 */
class WebIqMetalProvider implements LLMInterface
{
    public function generateResponse(string $prompt, array $options = []): string
    {
        $maxTokens   = (int)   ($options['max_tokens']   ?? 256);
        $temperature = (float) ($options['temperature']  ?? 0.7);
        $topP        = (float) ($options['top_p']        ?? 0.9);
        $modelPath   = (string)($options['model_path']   ?? '');

        // ── Try Metal (macOS only) ─────────────────────────────────────────────
        if (WebIqMetalEngine::isAvailable()) {
            try {
                $text = WebIqMetalEngine::generate(
                    prompt:       $this->formatPrompt($prompt),
                    maxNewTokens: $maxTokens,
                    temperature:  $temperature,
                    topP:         $topP,
                    modelPath:    $modelPath,
                );

                $device = WebIqMetalEngine::deviceName() ?? 'Apple Metal GPU';
                return "⚡ **WebIQ Metal ({$device})**:\n\n{$text}";
            } catch (\Throwable $e) {
                log_message('warning', '[WebIqMetalProvider] Metal inference failed: ' . $e->getMessage());
                // Fall through to cloud/pure-PHP fallback
            }
        }

        // ── Fallback: WebIQ (Pure PHP / Cloud API) ────────────────────────────
        $fallback = new WebIqProvider();
        $response = $fallback->generateResponse($prompt, $options);

        // Label the response clearly as a fallback
        $reason = WebIqMetalEngine::isAvailable()
            ? '(Metal fallback due to inference error)'
            : $this->unavailableReason();

        return "**WebIQ Metal fallback {$reason}**\n\n" . $response;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Format the prompt into Llama 3 / TinyLlama chat format.
     */
    private function formatPrompt(string $userMessage): string
    {
        // Llama 3 Instruct format
        return "<|begin_of_text|><|start_header_id|>system<|end_header_id|>\n" .
               "You are ChatIgniter AI running on Apple Metal GPU via WebIQ Metal engine. Be helpful and concise.\n" .
               "<|eot_id|><|start_header_id|>user<|end_header_id|>\n" .
               "{$userMessage}\n" .
               "<|eot_id|><|start_header_id|>assistant<|end_header_id|>\n";
    }

    private function unavailableReason(): string
    {
        if (PHP_OS_FAMILY !== 'Darwin') {
            return '(requires macOS)';
        }
        if (!extension_loaded('ffi')) {
            return '(requires ffi.enable=1)';
        }
        if (WebIqMetalEngine::findModelFile() === null) {
            return '(no model — run: php spark webiq:download-model)';
        }
        return '(unavailable)';
    }
}
