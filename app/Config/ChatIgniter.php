<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class ChatIgniter extends BaseConfig
{
    private ?array $databaseSettings = null;

    /**
     * Default Provider to use: 'ollama', 'openrouter', 'huggingface'
     */
    public string $defaultProvider = 'webiq';

    /**
     * Native PHP GGUF Model (Camelid-PHP architecture)
     */
    public string $nativePhpModel = 'Llama-3.2-1B-Instruct-Q8_0.gguf';


    /**
     * Maximum free queries allowed for unauthenticated guests
     */
    public int $guestQueryLimit = 1;

    /**
     * Ollama Settings (Local LLM)
     */
    public string $ollamaBaseUrl = 'http://localhost:11434';
    public string $ollamaModel   = 'llama3';

    /**
     * OpenRouter Settings
     */
    public string $openRouterApiKey = '';
    public string $openRouterModel  = 'openrouter/auto';


    /**
     * HuggingFace Settings
     */
    public string $huggingFaceApiKey = '';
    public string $huggingFaceModel  = 'meta-llama/Llama-3.3-70B-Instruct';

    /**
     * WebGPU Client-Side Model (Transformers.js)
     */
    public string $webgpuModel = 'Xenova/Qwen1.5-0.5B-Chat';

    public bool $webiqAgentEnabled = false;
    public int $webiqMaxTokens = 512;
    public float $webiqTemperature = 0.7;
    public string $webiqMetalModelPath = '';

    public function __construct()
    {
        parent::__construct();

        $this->resolveSetting('LLM_PROVIDER', $this->defaultProvider);
        $this->resolveSetting('NATIVE_PHP_MODEL', $this->nativePhpModel);
        $this->resolveSetting('WEBGPU_MODEL', $this->webgpuModel);
        $this->resolveSetting('GUEST_QUERY_LIMIT', $this->guestQueryLimit);
        $this->resolveSetting('OLLAMA_BASE_URL', $this->ollamaBaseUrl);
        $this->resolveSetting('OLLAMA_MODEL', $this->ollamaModel);

        $this->resolveSetting('OPENROUTER_API_KEY', $this->openRouterApiKey);
        $this->resolveSetting('OPENROUTER_MODEL', $this->openRouterModel);

        $this->resolveSetting('HUGGINGFACE_API_KEY', $this->huggingFaceApiKey);
        $this->resolveSetting('HUGGINGFACE_MODEL', $this->huggingFaceModel);
        $this->resolveSetting('WEBIQ_AGENT_ENABLED', $this->webiqAgentEnabled);
        $this->resolveSetting('WEBIQ_MAX_TOKENS', $this->webiqMaxTokens);
        $this->resolveSetting('WEBIQ_TEMPERATURE', $this->webiqTemperature);
        $this->resolveSetting('WEBIQ_METAL_MODEL_PATH', $this->webiqMetalModelPath);
    }


    /**
     * Preference order:
     * 1. Database value
     * 2. .env environment variable
     * 3. Hardcoded property default
     */
    protected function resolveSetting(string $key, &$property): void
    {
        if ($this->databaseSettings === null) {
            $db = \Config\Database::connect();
            $this->databaseSettings = [];
            if ($db->tableExists('settings')) {
                $this->databaseSettings = array_column($db->table('settings')->get()->getResultArray(), 'value', 'key');
            }
        }
        $value = $this->databaseSettings[$key] ?? env($key);
        if ($value === null) {
            return;
        }
        if (is_bool($property)) {
            $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed === null) {
                throw new \InvalidArgumentException($key . ' must be a boolean.');
            }
            $property = $parsed;
        } elseif (is_int($property)) {
            $property = (int) $value;
        } elseif (is_float($property)) {
            $property = (float) $value;
        } else {
            $property = (string) $value;
        }
    }
}
