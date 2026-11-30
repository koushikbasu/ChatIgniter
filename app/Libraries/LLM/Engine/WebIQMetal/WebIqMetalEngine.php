<?php

namespace App\Libraries\LLM\Engine\WebIQMetal;

use App\Libraries\LLM\Engine\WebIQMetal\Camelid\MetalBackend;
use App\Libraries\LLM\Engine\WebIQMetal\Camelid\ModelLoader;
use App\Libraries\LLM\Engine\WebIQMetal\Camelid\Generator;
use App\Libraries\LLM\Engine\WebIQMetal\Camelid\Sampler;

/**
 * WebIQ Metal Engine
 *
 * Integrates the full Camelid-PHP GGUF inference stack into ChatIgniter.
 * Runs Llama 3.2 / TinyLlama models on the Mac GPU via Apple Metal FFI.
 *
 * Based on Camelid-PHP (https://github.com/camelid-php/camelid-php).
 * Source files adapted from PhpMetalLlama → App\Libraries\LLM\Engine\WebIQMetal\Camelid namespace.
 *
 * Requirements:
 *  - macOS with Apple Silicon or AMD GPU
 *  - PHP 8.2+ with ffi.enable=1 in php.ini
 *  - GGUF model file (download with: php spark webiq:download-model)
 *  - Metal framework at /System/Library/Frameworks/Metal.framework/Metal
 *
 * Graceful degradation: if any requirement is missing, generate() throws
 * a RuntimeException — the caller (WebIqMetalProvider) handles the fallback.
 */
class WebIqMetalEngine
{
    private static ?string $defaultModelPath = null;

    /**
     * Generate text from a prompt using the Apple Metal GPU.
     *
     * @param string $prompt        Full prompt text (system + user)
     * @param int    $maxNewTokens  Maximum tokens to generate
     * @param float  $temperature   Sampling temperature (0.0 = greedy, 1.0 = creative)
     * @param float  $topP         Nucleus sampling threshold
     * @param string $modelPath    Path to .gguf model file
     * @return string              Generated text
     * @throws \RuntimeException  If Metal is not available or model is missing
     */
    public static function generate(
        string $prompt,
        int    $maxNewTokens = 256,
        float  $temperature  = 0.7,
        float  $topP         = 0.9,
        string $modelPath    = ''
    ): string {
        self::assertRequirements();

        $modelPath     = $modelPath ?: self::resolveModelPath();
        $tokenizerPath = dirname($modelPath) . '/tokenizer.bin';

        // Initialise Metal GPU backend
        $metal = new MetalBackend();

        // Load GGUF model + tokenizer
        $runtime = ModelLoader::load(
            metal:           $metal,
            modelPath:       $modelPath,
            tokenizerPath:   $tokenizerPath,
            contextLimit:    null,
            onLoadProgress:  null,
        );

        // Build generator
        $generator = new Generator($runtime->model, $runtime->tokenizer);

        // Build sampler
        $sampler = new Sampler(
            temperature: $temperature,
            topP:        $topP,
        );

        // Run generation
        $result = $generator->generate(
            prompt:        $prompt,
            maxNewTokens:  $maxNewTokens,
            sampler:       $sampler,
            onToken:       null,
            parseSpecial:  false,
        );

        return $result->text;
    }

    /**
     * Check if Metal inference is available on this machine.
     */
    public static function isAvailable(): bool
    {
        if (PHP_OS_FAMILY !== 'Darwin') {
            return false;
        }

        if (!extension_loaded('ffi')) {
            return false;
        }

        if (!file_exists('/System/Library/Frameworks/Metal.framework/Metal')) {
            return false;
        }

        return self::findModelFile() !== null;
    }

    /**
     * Return the detected/configured model path, or null if none found.
     */
    public static function findModelFile(): ?string
    {
        $candidates = [
            config('ChatIgniter')->webiqMetalModelPath,
            ROOTPATH . 'models/Llama-3.2-1B-Instruct-Q8_0.gguf',
            ROOTPATH . 'writable/models/Llama-3.2-1B-Instruct-Q8_0.gguf',
            ROOTPATH . 'models/tinystories15M_F32.bin',
        ];

        foreach ($candidates as $path) {
            if (!empty($path) && file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Get the active device name (e.g. "Apple M1 Pro") or null.
     */
    public static function deviceName(): ?string
    {
        if (!self::isAvailable()) {
            return null;
        }

        try {
            $metal = new MetalBackend();
            return $metal->deviceName();
        } catch (\Throwable) {
            return null;
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────────────────────────

    private static function assertRequirements(): void
    {
        if (PHP_OS_FAMILY !== 'Darwin') {
            throw new \RuntimeException('WebIQ Metal requires macOS. Current OS: ' . PHP_OS_FAMILY);
        }

        if (!extension_loaded('ffi')) {
            throw new \RuntimeException('WebIQ Metal requires PHP FFI extension. Add ffi.enable=1 to php.ini.');
        }

        if (!file_exists('/System/Library/Frameworks/Metal.framework/Metal')) {
            throw new \RuntimeException('Apple Metal framework not found. WebIQ Metal requires a Mac with Metal support.');
        }
    }

    private static function resolveModelPath(): string
    {
        $path = self::findModelFile();
        if ($path === null) {
            throw new \RuntimeException(
                "No GGUF model found. Run: php spark webiq:download-model\n" .
                "Expected at: " . ROOTPATH . "models/Llama-3.2-1B-Instruct-Q8_0.gguf"
            );
        }
        return $path;
    }
}
