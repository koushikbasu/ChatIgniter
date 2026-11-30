<?php

namespace Tests\Unit;

use App\Models\SettingModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\ChatIgniter;

final class ChatIgniterConfigTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        (new SettingModel())->truncate();
    }

    protected function tearDown(): void
    {
        (new SettingModel())->truncate();
        parent::tearDown();
    }

    public function testClearedDatabaseApiKeyOverridesEnvironment(): void
    {
        $environment = $_ENV;
        try {
            $_ENV['OPENROUTER_API_KEY'] = 'synthetic-environment-key';
            $settings = new SettingModel();
            $settings->setSetting('OPENROUTER_API_KEY', '');
            $this->assertSame('', (new ChatIgniter())->openRouterApiKey);
            $settings->delete('OPENROUTER_API_KEY');
            $this->assertSame('synthetic-environment-key', (new ChatIgniter())->openRouterApiKey);
        } finally {
            $_ENV = $environment;
        }
    }

    public function testAdminWebIqSettingsOverrideEnvironmentWithCorrectTypes(): void
    {
        $environment = $_ENV;
        try {
            $_ENV['WEBIQ_AGENT_ENABLED'] = 'true';
            $_ENV['WEBIQ_MAX_TOKENS'] = '512';
            $settings = new SettingModel();
            $settings->setSetting('WEBIQ_AGENT_ENABLED', '0');
            $settings->setSetting('WEBIQ_MAX_TOKENS', '1024');
            $settings->setSetting('WEBIQ_TEMPERATURE', '0.2');
            $settings->setSetting('WEBIQ_METAL_MODEL_PATH', '/synthetic/model.gguf');
            $config = new ChatIgniter();
            $this->assertFalse($config->webiqAgentEnabled);
            $this->assertSame(1024, $config->webiqMaxTokens);
            $this->assertSame(0.2, $config->webiqTemperature);
            $this->assertSame('/synthetic/model.gguf', $config->webiqMetalModelPath);
        } finally {
            $_ENV = $environment;
        }
    }
}
