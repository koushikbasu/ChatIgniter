<?php

namespace App\Libraries\LLM;

use App\Libraries\LLM\Providers\OllamaProvider;
use App\Libraries\LLM\Providers\OpenRouterProvider;
use App\Libraries\LLM\Providers\HuggingFaceProvider;
use App\Libraries\LLM\Providers\NativePhpProvider;
use InvalidArgumentException;

class LLMFactory
{
    public static function create(?string $provider = null): LLMInterface
    {
        $config = function_exists('config') ? config('ChatIgniter') : new \Config\ChatIgniter();
        $providerName = strtolower($provider ?? $config->defaultProvider ?? 'native_php');

        return match ($providerName) {
            'webiq'        => new \App\Libraries\LLM\Providers\WebIqProvider($config),
            'webiq_metal'  => new \App\Libraries\LLM\Providers\WebIqMetalProvider($config),
            'native_php'   => new NativePhpProvider($config),
            'ollama'       => new OllamaProvider($config),
            'openrouter'   => new OpenRouterProvider($config),
            'huggingface'  => new HuggingFaceProvider($config),
            default        => throw new InvalidArgumentException('Unsupported server-side provider.'),
        };
    }
}
