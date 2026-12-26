<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

class UserTableSeeder extends Seeder
{
    public function run(): void
    {
        $defaultUsers = [
            [
                'name' => (string) env('SEED_ADMIN_NAME', 'John Doe'),
                'email' => (string) env('SEED_ADMIN_EMAIL', 'admin@admin.com'),
                'password' => (string) env('SEED_ADMIN_PASSWORD', 'lovesong19841362'),
                'role' => 'super admin',
            ],
        ];

        foreach ($defaultUsers as $userData) {
            $user = User::query()->firstOrCreate(
                ['email' => $userData['email']],
                [
                    'email' => $userData['email'],
                    'password' => Hash::make($userData['password']),
                    'name' => $userData['name'],
                ]
            );

            if ($user->status !== UserModel::STATUS_ACTIVE) {
                $user->status = UserModel::STATUS_ACTIVE;
                $user->email_verified_at ??= now();
                $user->save();
            }

            if (method_exists($user, 'assignRole')) {
                $user->assignRole($userData['role']);
            }
        }
    }
}

