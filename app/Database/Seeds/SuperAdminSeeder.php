<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run()
    {
        $userModel = new \App\Models\UserModel();

        $email = env('SUPERADMIN_EMAIL', 'admin@chatigniter.com');
        if ($userModel->where('email', $email)->first()) {
            return;
        }

        $password = env('SUPERADMIN_PASSWORD');
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            throw new \RuntimeException('Set SUPERADMIN_PASSWORD to at least 8 characters and at most 72 bytes before creating the initial administrator.');
        }

        $id = $userModel->insert([
            'name'                 => 'Super Admin',
            'email'                => $email,
            'password'             => $password,
            'role'                 => 'superadmin',
            'must_change_password' => 1,
        ]);
        if ($id === false) {
            throw new \RuntimeException(implode(' ', $userModel->errors()));
        }
    }
}
