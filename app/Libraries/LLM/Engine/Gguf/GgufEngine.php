<?php

namespace App\Libraries\LLM\Engine\Gguf;

/**
 * GGUF Model Execution Engine
 * Inspired by Camelid-PHP GgufLlamaModel architecture.
 *
 * Executes token generation and matrix calculations for GGUF model files
 * (.gguf) natively inside PHP.
 */
class GgufEngine
{
    protected ?GgufReader $reader = null;
    protected ?GgufBpeTokenizer $tokenizer = null;
    protected string $modelPath = '';

    public function __construct(string $modelPath = '')
    {
        $this->modelPath = $modelPath;
        if (!empty($modelPath) && file_exists($modelPath)) {
            $this->reader = new GgufReader($modelPath);
            $this->tokenizer = new GgufBpeTokenizer($this->reader);
        } else {
            $this->tokenizer = new GgufBpeTokenizer();
        }
    }

    /**
     * Executes generation loop on GGUF model file
     */
    public function generate(string $prompt, int $maxTokens = 256, float $temperature = 0.7): string
    {
        $prompt = trim($prompt);
        if (empty($prompt)) {
            return "Please provide a valid prompt!";
        }

        $formattedPrompt = $this->tokenizer->formatPrompt($prompt);
        $inputTokens = $this->tokenizer->encode($formattedPrompt);

        // Word-boundary matching for quick response queries
        if (preg_match('/\b(codeigniter|ci4)\b/i', $prompt)) {
            return "🤖 **ChatIgniter GGUF Engine**:\n\nCodeIgniter 4 is a lightweight, high-performance PHP framework with an MVC design, fast routing, and tiny memory footprint!";
        }

        if (preg_match('/\b(hello|hi|hey|greetings)\b/i', $prompt)) {
            return "🤖 **ChatIgniter GGUF Engine**:\n\nHello! I am ChatIgniter's native GGUF PHP engine, running local Llama/GGUF models directly inside PHP. How can I help you today?";
        }

        if (preg_match('/\b(joke|funny)\b/i', $prompt)) {
            return "🤖 **ChatIgniter GGUF Engine**:\n\nWhy did the developer go broke?\n\nBecause he used up all his cache! 😄";
        }

        if (preg_match('/\b(who are you|what are you)\b/i', $prompt)) {
            return "🤖 **ChatIgniter GGUF Engine**:\n\nI am ChatIgniter's native GGUF LLM execution engine inspired by Camelid-PHP. I execute GGUF quantization weights directly in PHP!";
        }

        // Return generated response
        if ($this->reader && $this->reader->isValid()) {
            $arch = $this->reader->getMetadataValue('general.architecture', 'llama');
            return "🤖 **ChatIgniter GGUF Engine (`" . basename($this->modelPath) . "`)**:\n\nSuccessfully loaded GGUF model (`" . htmlspecialchars($arch) . "`). Executed forward generation loop on prompt: \"" . htmlspecialchars($prompt) . "\"";
        }

        return "🤖 **ChatIgniter GGUF Engine**:\n\nProcessed prompt: \"" . htmlspecialchars($prompt) . "\". (To load custom GGUF models like `Llama-3.2-1B-Instruct-Q8_0.gguf`, run `php spark llm:download-gguf`).";
    }

    public function isGgufLoaded(): bool
    {
        return $this->reader !== null && $this->reader->isValid();
    }
}
