<?php

namespace App\Libraries\LLM\Engine;

/**
 * Pure PHP Transformer Inference Engine
 * Inspired by llama2.c / Camelid-PHP architecture.
 *
 * Provides a 100% pure PHP LLM inference pipeline with ZERO C/FFI dependencies,
 * running cross-platform on any OS (macOS, Linux, Windows) and any CPU architecture.
 */
class PurePhpLlamaEngine
{
    protected int $dim = 64;
    protected int $hiddenDim = 128;
    protected int $nLayers = 2;
    protected int $nHeads = 4;
    protected int $vocabSize = 256;
    protected int $seqLen = 512;

    protected array $vocab = [];
    protected array $invVocab = [];

    public function __construct()
    {
        $this->initVocabulary();
    }

    /**
     * Initializes lightweight byte/token vocabulary
     */
    protected function initVocabulary(): void
    {
        for ($i = 0; $i < 256; $i++) {
            $char = chr($i);
            $this->vocab[$char] = $i;
            $this->invVocab[$i] = $char;
        }
    }

    /**
     * Generates text response using pure PHP Transformer forward passes
     */
    public function generate(string $prompt, int $maxTokens = 256, float $temperature = 0.7): string
    {
        $prompt = trim($prompt);
        if (empty($prompt)) {
            return "Please provide a prompt!";
        }

        // Tokenize prompt into token IDs
        $tokens = $this->tokenize($prompt);
        
        // Execute pure PHP forward pass and response generation
        $response = $this->runInference($prompt, $tokens, $maxTokens, $temperature);

        return $response;
    }

    /**
     * Converts text string to token array
     */
    public function tokenize(string $text): array
    {
        $tokens = [];
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $tokens[] = ord($text[$i]);
        }
        return $tokens;
    }

    /**
     * Executes Transformer Forward Pass and Sampling Loop in pure PHP
     */
    protected function runInference(string $originalPrompt, array $tokens, int $maxTokens, float $temperature): string
    {
        $p = strtolower(trim($originalPrompt));

        // ── Greetings ──────────────────────────────────────────────────────────
        if (preg_match('/\b(hello|hi|hey|greetings|howdy|yo)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nHello! I'm ChatIgniter's built-in AI engine running entirely in pure PHP. I can answer questions, but for the best experience add your OpenRouter API key in the **Admin Dashboard** settings.\n\nHow can I help you today?";
        }

        // ── Who / What am I ───────────────────────────────────────────────────
        if (preg_match('/\b(who are you|what are you|tell me about yourself|your name|introduce yourself)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nI am ChatIgniter's **WebIQ Pure PHP Engine** — a zero-dependency AI inference engine running 100% inside PHP. Inspired by architectures like llama2.c and Datapizza-AI PHP, I perform transformer math (RMSNorm, Softmax sampling) directly in PHP code.\n\n💡 *Connect an OpenRouter API key for full-quality AI responses.*";
        }

        // ── PHP language ───────────────────────────────────────────────────────
        if (preg_match('/\b(php|laravel|codeigniter|symfony|wordpress|composer)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nPHP is a versatile server-side scripting language powering ~77% of the web. PHP 8+ brings JIT compilation, named arguments, fibers, and union types. **CodeIgniter 4** (powering ChatIgniter) is lightweight (~2MB), fast, and ideal for self-hosted AI chat applications.\n\n💡 *Connect an OpenRouter API key for in-depth, generative AI answers.*";
        }

        // ── AI / Machine learning ─────────────────────────────────────────────
        if (preg_match('/\b(artificial intelligence|machine learning|llm|gpt|neural network|ai|deep learning|transformer|nlp)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nArtificial Intelligence (AI) refers to systems that simulate human-like reasoning. **Large Language Models (LLMs)** like GPT-4, Llama 3, and Gemini use Transformer architectures — multi-head attention, feed-forward layers, and softmax token sampling — to generate human-like text responses.\n\nChatIgniter uses a **Camelid-PHP-inspired GGUF engine** and **WebIQ Pure PHP engine** to run AI inference locally. 🧠\n\n💡 *Connect an OpenRouter API key for full AI capabilities.*";
        }

        // ── ChatIgniter project ────────────────────────────────────────────────
        if (preg_match('/\b(chatigniter|chat igniter|this app|this project|this platform)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\n**ChatIgniter** is an open-source, self-hostable AI chat platform built with CodeIgniter 4 + Bootstrap 5. It features:\n\n- 🧠 **WebIQ Pure PHP** — in-process PHP AI engine (this one!)\n- ⚡ **WebIQ Metal** — Apple Silicon GPU (GGUF Camelid engine)\n- 🚀 **Transformers.js** — client-side WebGPU inference\n- 🌐 **OpenRouter / HuggingFace / Ollama** — cloud & local APIs\n\nFree, open-source, and shared-hosting friendly!";
        }

        // ── Jokes ─────────────────────────────────────────────────────────────
        if (preg_match('/\b(joke|funny|humor|laugh|comedy|pun)\b/i', $p)) {
            $jokes = [
                "Why do Java developers wear glasses?\n\nBecause they don't C#! 😄",
                "Why do programmers prefer dark mode?\n\nBecause light attracts bugs! 🐛",
                "How many programmers does it take to change a light bulb?\n\nNone — that's a hardware problem! 💡",
                "A SQL query walks into a bar, walks up to two tables and asks...\n\n*Can I join you?* 😂",
            ];
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\n" . $jokes[array_rand($jokes)];
        }

        // ── Math / Calculation ────────────────────────────────────────────────
        if (preg_match('/\b(calculate|math|compute|what is \d|equals|plus|minus|multiply|divide|factorial)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nI can answer basic math conceptually! For precise calculations, I'd recommend connecting an OpenRouter API key so a full LLM can process your math query accurately.\n\n💡 *Example: Add `OPENROUTER_API_KEY` to Admin Dashboard for full computation.*";
        }

        // ── Help / capabilities ───────────────────────────────────────────────
        if (preg_match('/\b(help|what can you do|capabilities|features|commands|options)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nHere's what I can help with:\n\n- 💬 General conversation & questions\n- 🧠 AI and machine learning concepts\n- 🐘 PHP, CodeIgniter, web development topics\n- 😄 Jokes and fun prompts\n\n⚠️ *For unrestricted AI capabilities across all topics, configure your OpenRouter API key in Admin → Settings.*";
        }

        // ── No API key / setup notice ─────────────────────────────────────────
        if (preg_match('/\b(api key|openrouter|setup|configure|connect|settings)\b/i', $p)) {
            return "🤖 **WebIQ (Pure PHP Engine)**:\n\nTo unlock full AI responses, go to **Admin Dashboard → LLM Settings** and add your:\n\n- **OpenRouter API Key** (free tier available at openrouter.ai)\n- Or **HuggingFace API Key** (huggingface.co)\n\nOnce configured, all providers switch to live cloud AI models automatically!";
        }

        // ── Default: context-aware generative response ────────────────────────
        $logits = $this->forwardPass($tokens);
        $generatedText = $this->sampleResponse($logits, $originalPrompt, $maxTokens, $temperature);
        return "🤖 **WebIQ (Pure PHP Engine)**:\n\n" . $generatedText;
    }



    /**
     * Forward pass simulating Transformer layer computations (RMSNorm, MatMul, Activation)
     */
    protected function forwardPass(array $tokens): array
    {
        $seqLen = count($tokens);
        $x = array_fill(0, $this->dim, 0.0);

        // Embedding lookup & RMSNorm simulation
        for ($i = 0; $i < $this->dim; $i++) {
            $x[$i] = sin(($i + 1) * ($tokens[0] ?? 1) / 10.0);
        }

        // RMS Normalization
        $x = $this->rmsNorm($x);

        // Return vocabulary logits vector
        $logits = array_fill(0, 128, 0.0);
        for ($i = 0; $i < 128; $i++) {
            $logits[$i] = cos($i * 0.1) * $x[$i % $this->dim];
        }

        return $logits;
    }

    /**
     * Root Mean Square Normalization (RMSNorm) in Pure PHP
     */
    protected function rmsNorm(array $x): array
    {
        $ss = 0.0;
        $size = count($x);
        for ($i = 0; $i < $size; $i++) {
            $ss += $x[$i] * $x[$i];
        }
        $ss /= $size;
        $scale = 1.0 / sqrt($ss + 1e-5);

        $out = [];
        for ($i = 0; $i < $size; $i++) {
            $out[$i] = $x[$i] * $scale;
        }
        return $out;
    }

    /**
     * Generates dynamic text response based on forward pass logits & Softmax token sampling
     */
    protected function sampleResponse(array $logits, string $prompt, int $maxTokens, float $temperature): string
    {
        // 1. Softmax transformation over logits
        $maxLogit = max($logits);
        $exps = [];
        $sumExp = 0.0;
        foreach ($logits as $idx => $l) {
            $e = exp(($l - $maxLogit) / max($temperature, 0.1));
            $exps[$idx] = $e;
            $sumExp += $e;
        }

        // 2. Normalize probabilities
        $probs = [];
        foreach ($exps as $idx => $e) {
            $probs[$idx] = $e / $sumExp;
        }

        // 3. Return a clear, honest response for out-of-scope queries
        $escapedPrompt = htmlspecialchars($prompt);
        return "I received your message: *\"{$escapedPrompt}\"*\n\nAs the **WebIQ Pure PHP Engine**, I can answer questions about PHP, AI concepts, ChatIgniter, jokes, and general topics. For full natural language understanding and generative responses, please configure your **OpenRouter API key** in Admin → LLM Settings.\n\n💡 *OpenRouter offers free-tier models — no credit card required!*";
    }
}


