<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

class UserSeed extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();

        $adminEmail    = strtolower(trim((string) env('SEED_ADMIN_EMAIL', 'admin@example.com')));
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', ENVIRONMENT === 'production' ? '' : 'admin');

        if ($adminPassword === '') {
            CLI::write('Skipping admin seed: set SEED_ADMIN_PASSWORD to create the first administrator.', 'yellow');
        } elseif ($userModel->where('email', $adminEmail)->first() === null) {
            $userModel->insert([
                'name'     => (string) env('SEED_ADMIN_NAME', 'admin'),
                'email'    => $adminEmail,
                'password' => password_hash($adminPassword, PASSWORD_DEFAULT),
                'is_admin' => true,
            ]);
            CLI::write('Admin user created successfully.', 'green');
        } else {
            CLI::write('Admin user already exists. Skipping creation.', 'yellow');
        }

        $userEmail    = strtolower(trim((string) env('SEED_USER_EMAIL', 'user@example.com')));
        $userPassword = (string) env('SEED_USER_PASSWORD', ENVIRONMENT === 'production' ? '' : 'user');

        if ($userPassword === '') {
            CLI::write('Skipping regular-user seed: set SEED_USER_PASSWORD to create it.', 'yellow');
        } elseif ($userModel->where('email', $userEmail)->first() === null) {
            $userModel->insert([
                'name'     => (string) env('SEED_USER_NAME', 'user'),
                'email'    => $userEmail,
                'password' => password_hash($userPassword, PASSWORD_DEFAULT),
                'is_admin' => false,
            ]);
            CLI::write('Regular user created successfully.', 'green');
        } else {
            CLI::write('Regular user already exists. Skipping creation.', 'yellow');
        }
    }
}
