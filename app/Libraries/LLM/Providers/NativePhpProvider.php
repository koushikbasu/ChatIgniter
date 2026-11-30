<?php

namespace App\Libraries\LLM\Providers;

use App\Libraries\LLM\LLMInterface;
use App\Libraries\LLM\Engine\Gguf\GgufEngine;
use App\Libraries\LLM\Engine\PurePhpLlamaEngine;
use Config\ChatIgniter;

class NativePhpProvider implements LLMInterface
{
    protected ChatIgniter $config;

    public function __construct(?ChatIgniter $config = null)
    {
        $this->config = $config ?? (function_exists('config') ? config('ChatIgniter') : new ChatIgniter());
    }

    public function generateResponse(string $prompt, array $options = []): string
    {
        $modelName = $options['model'] ?? $this->config->nativePhpModel ?? 'Llama-3.2-1B-Instruct-Q8_0.gguf';
        $maxTokens = $options['max_tokens'] ?? 256;

        // Check if GGUF model file exists in writable/models/
        $modelPath = WRITEPATH . 'models/' . $modelName;
        if (file_exists($modelPath)) {
            $ggufEngine = new GgufEngine($modelPath);
            return "**Demo only: this GGUF path does not perform trained-model inference.**\n\n" . $ggufEngine->generate($prompt, $maxTokens);
        }

        // Native Pure PHP Transformer Engine
        $pureEngine = new PurePhpLlamaEngine();
        return "**Offline demo: canned responses, not trained-model inference.**\n\n" . $pureEngine->generate($prompt, $maxTokens);
    }
}

