<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\IdentitySchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class CreateAdmin extends Command
{
    protected $signature = 'solekan:admin {email?}';
    protected $description = 'Create a new site administrator with an interactively entered password';

    public function handle(): int
    {
        IdentitySchema::assertCompatible();

        $email = strtolower(trim((string) ($this->argument('email') ?? $this->ask('Email'))));
        $name = trim((string) $this->ask('Name'));
        $password = (string) $this->secret('Password (at least 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(compact('email', 'name', 'password'), [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);

        if ($validator->fails() || strlen($password) > 72 || ! hash_equals($password, $confirmation)) {
            $this->error('Invalid name, email or password, or passwords do not match.');

            return self::FAILURE;
        }

        if (UserModel::query()->where('email', $email)->exists()) {
            $this->error('Account already exists; its password and privileges have not been changed.');

            return self::FAILURE;
        }

        DB::transaction(static function () use ($email, $name, $password): void {
            $role = RoleModel::findOrCreate('super admin', 'web');
            foreach (['super admin', 'manage role_permissions'] as $permission) {
                $role->givePermissionTo(PermissionModel::findOrCreate($permission, 'web'));
            }

            $user = new UserModel(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $user->forceFill(['status' => UserModel::STATUS_ACTIVE, 'email_verified_at' => now()])->save();
            $user->assignRole($role);
        });

        $this->info('Administrator created. No password is logged.');

        return self::SUCCESS;
    }
}
