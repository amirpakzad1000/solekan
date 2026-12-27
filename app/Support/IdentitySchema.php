<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class IdentitySchema
{
    public static function assertCompatible(): void
    {
        if (config('auth.providers.users.model') !== UserModel::class
            || ! config('user.load_migrations')
            || ! config('role-permission.use_uuid_models')
            || ! config('role-permission.load_migrations')) {
            throw new RuntimeException('Solekan requires the package UUID identity configuration. Clear the configuration cache.');
        }

        foreach (['users', 'roles', 'permissions'] as $table) {
            if (Schema::hasTable($table)
                && ! in_array(strtolower(Schema::getColumnType($table, 'id')), ['string', 'varchar', 'char', 'text', 'uuid', 'nvarchar'], true)) {
                throw new RuntimeException("Incompatible {$table}.id: existing integer identity. Back up and plan a separate migration or select a new empty database. No data was deleted.");
            }
        }

        if (Schema::hasTable('users') && ! Schema::hasColumns('users', ['status', 'username', 'otp_code'])) {
            throw new RuntimeException('Existing users table is not the package identity schema. Select an empty database or plan a data migration.');
        }

        if (Schema::hasTable('migrations')
            && ! Schema::hasTable('users')
            && \Illuminate\Support\Facades\DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->exists()) {
            throw new RuntimeException('User migration is recorded but users table is missing. Repair the database before migrating.');
        }
    }
}
