<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use App\Controllers\ChatController;
use App\Controllers\AuthController;
use App\Controllers\AdminController;
use App\Models\UserModel;
use App\Models\ChatModel;

/**
 * @internal
 */
final class ControllersTest extends CIUnitTestCase
{
    use ControllerTestTrait;
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        (new UserModel())->truncate();
        (new ChatModel())->truncate();
    }

    public function testChatIndexView(): void
    {
        $result = $this->controller(ChatController::class)
                       ->execute('index');

        $this->assertTrue($result->isOK());
        $this->assertTrue($result->see('ChatIgniter'));
        $this->assertStringContainsString('name="X-CSRF-TOKEN"', $result->getBody());
    }

    public function testAuthRegisterControllerFlow(): void
    {
        $regBody = json_encode([
            'name'     => 'Controller User',
            'email'    => 'ctrl@example.com',
            'password' => 'pass1234'
        ]);

        $regResult = $this->withBody($regBody)
                          ->controller(AuthController::class)
                          ->execute('register');

        $this->assertTrue($regResult->isOK());
        $json = json_decode($regResult->getJSON(), true);
        $this->assertSame('success', $json['status']);
    }

    public function testAuthLoginControllerFlow(): void
    {
        (new \App\Services\AuthService())->register('Controller User', 'ctrl@example.com', 'pass1234');

        $loginBody = json_encode([
            'email'    => 'ctrl@example.com',
            'password' => 'pass1234'
        ]);

        $loginResult = $this->withBody($loginBody)
                           ->controller(AuthController::class)
                           ->execute('login');

        $this->assertTrue($loginResult->isOK());
        $loginJson = json_decode($loginResult->getJSON(), true);
        $this->assertSame('success', $loginJson['status']);
    }

    public function testAdminAccessDeniedForRegularUsers(): void
    {
        // Set user role to regular user
        session()->set([
            'is_logged_in' => true,
            'user_role'    => 'user'
        ]);

        $result = $this->controller(AdminController::class)
                       ->execute('index');

        // Should redirect to /
        $this->assertTrue($result->isRedirect());
    }

    public function testChatExportEndpoint(): void
    {
        // Seed chat message
        $chatModel = new ChatModel();
        $chatModel->insert([
            'session_id' => session_id(),
            'prompt'     => 'Export prompt test',
            'response'   => 'Export response test',
            'provider'   => 'openrouter'
        ]);

        $result = $this->controller(ChatController::class)
                       ->execute('export');

        $this->assertTrue($result->isOK());
        $this->assertStringContainsString('Export prompt test', $result->getBody());
        $this->assertStringContainsString('Export response test', $result->getBody());
    }
}
