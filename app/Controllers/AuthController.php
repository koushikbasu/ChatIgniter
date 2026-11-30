<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\AuthService;

class AuthController extends BaseController
{
    protected AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function login()
    {
        $jsonData = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $email    = $this->request->getPost('email') ?? $jsonData['email'] ?? '';
        $password = $this->request->getPost('password') ?? $jsonData['password'] ?? '';

        if (!is_string($email) || !is_string($password) || $email === '' || $password === '') {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Email and password must be non-empty strings.']);
        }

        $result = $this->authService->login($email, $password);

        if ($result['success']) {
            return $this->response->setJSON([
                'status'               => 'success',
                'message'              => 'Logged in successfully!',
                'must_change_password' => ((int)($result['user']['must_change_password'] ?? 0)) === 1,
                'user'                 => [
                    'name'  => $result['user']['name'],
                    'email' => $result['user']['email'],
                    'role'  => $result['user']['role'] ?? 'user',
                ]
            ]);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => $result['message']]);
    }

    public function register()
    {
        $jsonData = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $name     = $this->request->getPost('name') ?? $jsonData['name'] ?? '';
        $email    = $this->request->getPost('email') ?? $jsonData['email'] ?? '';
        $password = $this->request->getPost('password') ?? $jsonData['password'] ?? '';

        if (!is_string($name) || !is_string($email) || !is_string($password) || strlen($password) > 72) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Name, email, and password must be strings. Passwords must not exceed 72 bytes.']);
        }

        $result = $this->authService->register($name, $email, $password);

        if ($result['success']) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Account created successfully!',
                'user'    => [
                    'name'  => $result['user']['name'],
                    'email' => $result['user']['email']
                ]
            ]);
        }

        return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => $result['message']]);
    }

    public function changePassword()
    {
        $userId      = session()->get('user_id');
        $jsonData    = is_array(json_decode($this->request->getBody() ?? '', true)) ? json_decode($this->request->getBody(), true) : [];
        $newPassword = $this->request->getPost('new_password') ?? $jsonData['new_password'] ?? '';

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Login required.']);
        }
        if (!is_string($newPassword) || strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Use a password of at least 8 characters and at most 72 bytes.']);
        }

        if (!$this->authService->changePassword($userId, $newPassword)) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Password update failed. Check the password requirements.']);
        }
        session()->set('must_change_password', 0);

        return $this->response->setJSON(['status' => 'success', 'message' => 'Password updated successfully!']);
    }

    public function logout()
    {
        $this->authService->logout();
        return redirect()->to('/');
    }
}
