<?php

namespace Tests\Unit;

use App\Libraries\LLM\ProviderException;
use App\Libraries\LLM\Providers\HuggingFaceProvider;
use App\Libraries\LLM\Providers\OllamaProvider;
use App\Libraries\LLM\Providers\OpenRouterProvider;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;
use Config\ChatIgniter;
use Config\Services;
use PHPUnit\Framework\Attributes\DataProvider;

final class LLMProvidersTest extends CIUnitTestCase
{
    public static function providers(): array
    {
        return [
            'OpenRouter' => [OpenRouterProvider::class, 'https://openrouter.ai/api/v1/chat/completions', ['choices' => [['message' => ['content' => 'A real completion']]]]],
            'Hugging Face' => [HuggingFaceProvider::class, 'https://router.huggingface.co/v1/chat/completions', ['choices' => [['message' => ['content' => 'A real completion']]]]],
            'Ollama' => [OllamaProvider::class, 'http://localhost:11434/api/chat', ['message' => ['content' => 'A real completion']]],
        ];
    }

    #[DataProvider('providers')]
    public function testSuccessfulCompletionIncludesConversationContext(string $class, string $url, array $payload): void
    {
        $client = $this->createMock(CURLRequest::class);
        $response = (new Response(config('App')))->setJSON($payload);
        $client->expects($this->once())->method('post')
            ->with($url, $this->callback(function (array $options): bool {
                $this->assertSame([
                    ['role' => 'user', 'content' => 'Earlier question'],
                    ['role' => 'assistant', 'content' => 'Earlier answer'],
                    ['role' => 'user', 'content' => 'Follow-up question'],
                ], $options['json']['messages']);
                $this->assertFalse($options['http_errors']);
                return true;
            }))->willReturn($response);
        Services::injectMock('curlrequest', $client);

        $config = $this->providerConfig();
        $result = (new $class($config))->generateResponse('Follow-up question', [
            'history' => [['prompt' => 'Earlier question', 'response' => 'Earlier answer']],
        ]);
        $this->assertSame('A real completion', $result);
    }

    #[DataProvider('providers')]
    public function testUpstreamFailureIsNotPresentedAsAnAnswer(string $class, string $url, array $payload): void
    {
        $client = $this->createMock(CURLRequest::class);
        $client->method('post')->willReturn((new Response(config('App')))->setStatusCode(429)->setJSON(['error' => 'quota']));
        Services::injectMock('curlrequest', $client);

        $this->expectException(ProviderException::class);
        (new $class($this->providerConfig()))->generateResponse('Question');
    }

    #[DataProvider('providers')]
    public function testMalformedCompletionIsRejected(string $class, string $url, array $payload): void
    {
        $client = $this->createMock(CURLRequest::class);
        $client->method('post')->willReturn((new Response(config('App')))->setBody('not JSON'));
        Services::injectMock('curlrequest', $client);

        $this->expectException(ProviderException::class);
        (new $class($this->providerConfig()))->generateResponse('Question');
    }

    #[DataProvider('providers')]
    public function testTransportFailureIsExplicit(string $class, string $url, array $payload): void
    {
        $client = $this->createMock(CURLRequest::class);
        $client->method('post')->willThrowException(new HTTPException('Test transport failure'));
        Services::injectMock('curlrequest', $client);

        $this->expectException(ProviderException::class);
        (new $class($this->providerConfig()))->generateResponse('Question');
    }

    public function testOpenRouterRequiresCredentials(): void
    {
        $config = new ChatIgniter();
        $config->openRouterApiKey = '';
        $this->expectException(ProviderException::class);
        (new OpenRouterProvider($config))->generateResponse('Question');
    }

    public function testHuggingFaceRequiresCredentials(): void
    {
        $config = new ChatIgniter();
        $config->huggingFaceApiKey = '';
        $this->expectException(ProviderException::class);
        (new HuggingFaceProvider($config))->generateResponse('Question');
    }

    private function providerConfig(): ChatIgniter
    {
        $config = new ChatIgniter();
        $config->openRouterApiKey = 'test-key-not-a-credential';
        $config->huggingFaceApiKey = 'test-key-not-a-credential';
        return $config;
    }
}
