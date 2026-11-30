<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\ChatModel;
use App\Models\UsageLogModel;
use App\Libraries\LLM\Engine\WebIQ\WebIqClient;
use App\Libraries\LLM\Engine\WebIQMetal\WebIqMetalEngine;

class AdminController extends BaseController
{
    protected UserModel $userModel;
    protected ChatModel $chatModel;
    protected UsageLogModel $usageLogModel;

    public function __construct()
    {
        $this->userModel     = new UserModel();
        $this->chatModel     = new ChatModel();
        $this->usageLogModel = new UsageLogModel();
    }

    public function index()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['superadmin', 'admin'])) {
            return redirect()->to('/')->with('error', 'Access denied. Administrator privileges required.');
        }

        $config = config('ChatIgniter');

        // Provider health status
        $providerStatus = [
            'webiq_php'      => true,  // Always available
            'openrouter'     => !empty($config->openRouterApiKey),
            'huggingface'    => !empty($config->huggingFaceApiKey),
            'ollama'         => WebIqClient::isProviderAvailable('ollama', '/api/tags'),
            'metal_macos'    => PHP_OS_FAMILY === 'Darwin',
            'metal_ffi'      => extension_loaded('ffi'),
            'metal_model'    => WebIqMetalEngine::findModelFile() !== null,
            'metal_full'     => WebIqMetalEngine::isAvailable(),
            'metal_device'   => WebIqMetalEngine::isAvailable() ? WebIqMetalEngine::deviceName() : null,
        ];

        $data = [
            'userRole'           => $role,
            'totalUsers'         => $this->userModel->countAllResults(),
            'totalChats'         => $this->chatModel->countAllResults(),
            'totalGuests'        => $this->usageLogModel->where('is_guest', 1)->countAllResults(),
            'recentUsers'        => $this->userModel->orderBy('id', 'DESC')->findAll(10),
            'recentChats'        => $this->chatModel->orderBy('id', 'DESC')->findAll(10),
            'defaultProvider'    => $config->defaultProvider,
            'nativePhpModel'     => $config->nativePhpModel,
            'webgpuModel'        => $config->webgpuModel,
            'openRouterApiKey'   => $config->openRouterApiKey,
            'openRouterModel'    => $config->openRouterModel,
            'huggingFaceApiKey'  => $config->huggingFaceApiKey,
            'huggingFaceModel'   => $config->huggingFaceModel,
            'guestQueryLimit'    => $config->guestQueryLimit,
            'providerStatus'     => $providerStatus,
            // WebIQ settings
            'webiqAgentEnabled'  => $config->webiqAgentEnabled ? '1' : '0',
            'webiqMaxTokens'     => (string) $config->webiqMaxTokens,
            'webiqTemperature'   => (string) $config->webiqTemperature,
            'webiqModelPath'     => $config->webiqMetalModelPath,
        ];

        return view('admin/index', $data);
    }

    public function updateSettings()
    {
        $role = session()->get('user_role');
        if ($role !== 'superadmin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Only Super Admins can update system settings.']);
        }

        $settingModel = new \App\Models\SettingModel();
        $input = $this->request->getPost();
        foreach ($input as $value) {
            if (!is_string($value)) {
                return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Settings must be scalar form values.']);
            }
        }
        if (!$this->validateData($input, [
            'default_provider' => 'required|in_list[webiq,webiq_metal,local_js,native_php,openrouter,huggingface,ollama]',
            'guest_query_limit' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[2147483647]',
            'native_php_model' => 'if_exist|required|max_length[255]',
            'webgpu_model' => 'if_exist|required|max_length[255]',
            'openrouter_api_key' => 'if_exist|permit_empty|max_length[4096]',
            'openrouter_model' => 'if_exist|required|max_length[255]',
            'huggingface_api_key' => 'if_exist|permit_empty|max_length[4096]',
            'huggingface_model' => 'if_exist|required|max_length[255]',
            'webiq_agent_enabled' => 'if_exist|in_list[0,1]',
            'webiq_max_tokens' => 'if_exist|integer|greater_than_equal_to[64]|less_than_equal_to[4096]',
            'webiq_temperature' => 'if_exist|decimal|greater_than_equal_to[0]|less_than_equal_to[2]',
            'webiq_metal_model_path' => 'if_exist|permit_empty|max_length[4096]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => implode(' ', $this->validator->getErrors())]);
        }

        $fields = [
            'default_provider' => 'LLM_PROVIDER',
            'native_php_model' => 'NATIVE_PHP_MODEL',
            'webgpu_model' => 'WEBGPU_MODEL',
            'guest_query_limit' => 'GUEST_QUERY_LIMIT',
            'openrouter_api_key' => 'OPENROUTER_API_KEY',
            'openrouter_model' => 'OPENROUTER_MODEL',
            'huggingface_api_key' => 'HUGGINGFACE_API_KEY',
            'huggingface_model' => 'HUGGINGFACE_MODEL',
            'webiq_agent_enabled' => 'WEBIQ_AGENT_ENABLED',
            'webiq_max_tokens' => 'WEBIQ_MAX_TOKENS',
            'webiq_temperature' => 'WEBIQ_TEMPERATURE',
            'webiq_metal_model_path' => 'WEBIQ_METAL_MODEL_PATH',
        ];

        foreach ($fields as $field => $key) {
            if (array_key_exists($field, $input)) {
                $settingModel->setSetting($key, $input[$field]);
            }
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Settings saved to database successfully!',
        ]);
    }

    public function createAdmin()
    {
        $role = session()->get('user_role');
        if ($role !== 'superadmin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Only Super Admins can add new administrators.']);
        }

        $jsonData = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $name     = $this->request->getPost('name') ?? $jsonData['name'] ?? '';
        $email    = $this->request->getPost('email') ?? $jsonData['email'] ?? '';
        $password = $this->request->getPost('password') ?? $jsonData['password'] ?? '';

        if (!is_string($name) || !is_string($email) || !is_string($password) || strlen($password) > 72) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Provide name, email, and password as strings. Passwords must not exceed 72 bytes.']);
        }
        $name = trim($name);
        $email = strtolower(trim($email));

        if ($this->userModel->where('email', $email)->first()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Email address already exists.']);
        }

        $id = $this->userModel->insert([
            'name'                 => $name,
            'email'                => $email,
            'password'             => $password,
            'role'                 => 'admin',
            'must_change_password' => 1,
        ]);
        if ($id === false) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => implode(' ', $this->userModel->errors())]);
        }

        return $this->response->setJSON(['status' => 'success', 'message' => 'Admin account created successfully! Admin will be prompted to change password on first login.']);
    }
}
