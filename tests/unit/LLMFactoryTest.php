<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Libraries\LLM\LLMFactory;
use App\Libraries\LLM\Providers\OpenRouterProvider;
use App\Libraries\LLM\Providers\HuggingFaceProvider;
use App\Libraries\LLM\Providers\OllamaProvider;
use App\Libraries\LLM\Providers\NativePhpProvider;

/**
 * @internal
 */
final class LLMFactoryTest extends CIUnitTestCase
{
    public function testCreateOpenRouterProvider(): void
    {
        $provider = LLMFactory::create('openrouter');
        $this->assertInstanceOf(OpenRouterProvider::class, $provider);
    }

    public function testCreateHuggingFaceProvider(): void
    {
        $provider = LLMFactory::create('huggingface');
        $this->assertInstanceOf(HuggingFaceProvider::class, $provider);
    }

    public function testCreateOllamaProvider(): void
    {
        $provider = LLMFactory::create('ollama');
        $this->assertInstanceOf(OllamaProvider::class, $provider);
    }

    public function testUnknownProviderIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LLMFactory::create('invalid_provider');
    }

    public function testNativePhpFallbackNet(): void
    {
        $provider = LLMFactory::create('native_php');
        $this->assertInstanceOf(NativePhpProvider::class, $provider);
    }
}
