<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use App\Services\AuthService;
use App\Models\UserModel;

/**
 * @internal
 */
final class AuthServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        (new UserModel())->truncate();
    }

    public function testRegisterSuccess(): void
    {
        $authService = new AuthService();
        $result = $authService->register('Test User', 'test@example.com', 'secret123');

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('user', $result);
        $this->assertSame('Test User', $result['user']['name']);
        $this->assertSame('test@example.com', $result['user']['email']);
        $this->assertTrue(password_verify('secret123', $result['user']['password']));
    }

    public function testRegisterDuplicateEmail(): void
    {
        $authService = new AuthService();
        $authService->register('User One', 'duplicate@example.com', 'secret123');

        $result = $authService->register('User Two', 'duplicate@example.com', 'secret123');
        $this->assertFalse($result['success']);
        $this->assertSame('Email address is already registered.', $result['message']);
    }

    public function testLoginSuccessAndInvalidCredentials(): void
    {
        $authService = new AuthService();
        $authService->register('John Doe', 'john@example.com', 'password123');

        // Valid login
        $result = $authService->login('john@example.com', 'password123');
        $this->assertTrue($result['success']);
        $this->assertSame('John Doe', $result['user']['name']);

        // Invalid password
        $failResult = $authService->login('john@example.com', 'wrongpassword');
        $this->assertFalse($failResult['success']);

        // Non-existent email
        $nonExistentResult = $authService->login('nobody@example.com', 'password123');
        $this->assertFalse($nonExistentResult['success']);
    }

    public function testChangePassword(): void
    {
        $authService = new AuthService();
        $regResult = $authService->register('Admin User', 'admin@example.com', 'oldpassword');
        $userId = $regResult['user']['id'];

        $success = $authService->changePassword($userId, 'newpassword123');
        $this->assertTrue($success);

        $loginResult = $authService->login('admin@example.com', 'newpassword123');
        $this->assertTrue($loginResult['success']);
    }

    public function testLogoutClearsSession(): void
    {
        $authService = new AuthService();
        $authService->register('Jane Doe', 'jane@example.com', 'password123');
        $authService->login('jane@example.com', 'password123');

        $this->assertTrue(session()->get('is_logged_in'));

        $authService->logout();
        $this->assertNull(session()->get('is_logged_in'));
        $this->assertNull(session()->get('user_id'));
    }

    public function testInvalidRegistrationDoesNotCreateAnAccountOrSession(): void
    {
        (new AuthService())->logout();
        $result = (new AuthService())->register(' ', 'not-an-email', 'short');
        $this->assertFalse($result['success']);
        $this->assertSame(0, (new UserModel())->countAllResults());
        $this->assertNull(session()->get('is_logged_in'));
    }

    public function testFailedPasswordValidationPreservesExistingPassword(): void
    {
        $service = new AuthService();
        $registration = $service->register('Password User', 'password@example.com', 'original-password');
        $this->assertFalse($service->changePassword($registration['user']['id'], 'short'));
        $this->assertTrue($service->login('password@example.com', 'original-password')['success']);
    }

    public function testSeederRequiresPasswordAndNeverResetsExistingAccount(): void
    {
        $environment = $_ENV;
        try {
            $_ENV['SUPERADMIN_EMAIL'] = 'seeded-admin@example.test';
            $_ENV['SUPERADMIN_PASSWORD'] = 'Synthetic-initial-password';
            $seeder = new \App\Database\Seeds\SuperAdminSeeder(config('Database'));
            $seeder->run();
            $model = new UserModel();
            $initial = $model->where('email', 'seeded-admin@example.test')->first();
            $this->assertSame('superadmin', $initial['role']);
            $this->assertSame(1, (int) $initial['must_change_password']);
            $_ENV['SUPERADMIN_PASSWORD'] = 'Different-synthetic-password';
            $seeder->run();
            $this->assertSame($initial['password'], $model->find($initial['id'])['password']);
            $this->assertSame(1, $model->countAllResults());

            $_ENV['SUPERADMIN_EMAIL'] = 'unprovisioned@example.test';
            $_ENV['SUPERADMIN_PASSWORD'] = '';
            $this->expectException(\RuntimeException::class);
            $seeder->run();
        } finally {
            $_ENV = $environment;
        }
    }

    public function testOversizedMultibytePasswordIsRejectedBeforeHashing(): void
    {
        $result = (new AuthService())->register('Byte Limit', 'bytes@example.test', str_repeat("\xC3\xA9", 37));
        $this->assertFalse($result['success']);
        $this->assertSame(0, (new UserModel())->countAllResults());
    }
}
