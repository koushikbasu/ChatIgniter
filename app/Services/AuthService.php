<?php

namespace App\Services;

use App\Models\UserModel;
use App\Models\ChatModel;

class AuthService
{
    protected UserModel $userModel;
    protected ChatModel $chatModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->chatModel = new ChatModel();
    }

    public function register(string $name, string $email, string $password): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if (strlen($password) > 72) {
            return ['success' => false, 'message' => 'Passwords must not exceed 72 bytes.'];
        }
        if ($this->userModel->where('email', $email)->first()) {
            return ['success' => false, 'message' => 'Email address is already registered.'];
        }

        $userId = $this->userModel->insert([
            'name'     => $name,
            'email'    => $email,
            'password' => $password,
        ]);
        if ($userId === false) {
            return ['success' => false, 'message' => implode(' ', $this->userModel->errors())];
        }

        $user = $this->userModel->find($userId);
        $this->setSession($user);

        return ['success' => true, 'user' => $user];
    }

    public function login(string $email, string $password): array
    {
        $user = $this->userModel->where('email', strtolower(trim($email)))->first();

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password credentials.'];
        }

        $this->setSession($user);
        return ['success' => true, 'user' => $user];
    }

    public function logout(): void
    {
        session()->remove(['user_id', 'user_name', 'user_email', 'user_role', 'must_change_password', 'is_logged_in']);
        session()->regenerate(true);
    }

    public function changePassword(int $userId, string $newPassword): bool
    {
        return $this->userModel->update($userId, [
            'password'             => $newPassword,
            'must_change_password' => 0,
        ]);
    }

    protected function setSession(array $user): void
    {
        session()->set([
            'user_id'              => $user['id'],
            'user_name'            => $user['name'] ?? 'User',
            'user_email'           => $user['email'],
            'user_role'            => $user['role'] ?? 'user',
            'must_change_password' => (int)($user['must_change_password'] ?? 0),
            'is_logged_in'         => true,
        ]);

        // Migrate current guest chats to the user account
        $sessionId = session_id();
        if ($sessionId) {
            $this->chatModel->where('session_id', $sessionId)
                            ->where('user_id', null)
                            ->set(['user_id' => $user['id']])
                            ->update();
        }

        session()->regenerate(true);
    }
}
