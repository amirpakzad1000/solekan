<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $teams           = (bool) config('permission.teams', false);
        $tableNames      = config('permission.table_names');
        $columnNames     = config('permission.column_names');
        $pivotRole       = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';

        throw_if(
            empty($tableNames),
            new Exception('Error: config/permission.php not loaded. Run [php artisan config:clear]')
        );

        throw_if(
            $teams && empty($columnNames['team_foreign_key'] ?? null),
            new Exception('Error: team_foreign_key missing. Run [php artisan config:clear]')
        );

        Schema::create($tableNames['permissions'], function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create($tableNames['roles'], function (Blueprint $table) use ($teams, $columnNames) {
            $table->string('id', 64)->primary();

            if ($teams || config('permission.testing')) {
                $table->string($columnNames['team_foreign_key'], 64)
                    ->nullable()
                    ->index();
            }

            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $uniqueColumns = $teams
                ? [$columnNames['team_foreign_key'], 'name', 'guard_name']
                : ['name', 'guard_name'];

            $table->unique($uniqueColumns);
        });

        Schema::create($tableNames['model_has_permissions'], function (Blueprint $table) use (
            $tableNames,
            $columnNames,
            $pivotPermission,
            $teams
        ) {
            $table->string($pivotPermission, 64);
            $table->string('model_type');
            $table->string($columnNames['model_morph_key'], 64);

            if ($teams) {
                $table->string($columnNames['team_foreign_key'], 64)
                    ->nullable()
                    ->index();

                $table->primary([
                    $columnNames['team_foreign_key'],
                    $pivotPermission,
                    $columnNames['model_morph_key'],
                    'model_type',
                ]);
            } else {
                $table->primary([
                    $pivotPermission,
                    $columnNames['model_morph_key'],
                    'model_type',
                ]);
            }

            $table->index([$columnNames['model_morph_key'], 'model_type']);

            $table->foreign($pivotPermission)
                ->references('id')
                ->on($tableNames['permissions'])
                ->cascadeOnDelete();
        });

        Schema::create($tableNames['model_has_roles'], function (Blueprint $table) use (
            $tableNames,
            $columnNames,
            $pivotRole,
            $teams
        ) {
            $table->string($pivotRole, 64);
            $table->string('model_type');
            $table->string($columnNames['model_morph_key'], 64);

            if ($teams) {
                $table->string($columnNames['team_foreign_key'], 64)
                    ->nullable()
                    ->index();

                $table->primary([
                    $columnNames['team_foreign_key'],
                    $pivotRole,
                    $columnNames['model_morph_key'],
                    'model_type',
                ]);
            } else {
                $table->primary([
                    $pivotRole,
                    $columnNames['model_morph_key'],
                    'model_type',
                ]);
            }

            $table->index([$columnNames['model_morph_key'], 'model_type']);

            $table->foreign($pivotRole)
                ->references('id')
                ->on($tableNames['roles'])
                ->cascadeOnDelete();
        });

        Schema::create($tableNames['role_has_permissions'], function (Blueprint $table) use (
            $tableNames,
            $pivotRole,
            $pivotPermission
        ) {
            $table->string($pivotPermission, 64);
            $table->string($pivotRole, 64);

            $table->primary([$pivotPermission, $pivotRole]);

            $table->foreign($pivotPermission)
                ->references('id')
                ->on($tableNames['permissions'])
                ->cascadeOnDelete();

            $table->foreign($pivotRole)
                ->references('id')
                ->on($tableNames['roles'])
                ->cascadeOnDelete();
        });

        app('cache')
            ->store(config('permission.cache.store') !== 'default'
                ? config('permission.cache.store')
                : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');

        Schema::dropIfExists($tableNames['role_has_permissions']);
        Schema::dropIfExists($tableNames['model_has_roles']);
        Schema::dropIfExists($tableNames['model_has_permissions']);
        Schema::dropIfExists($tableNames['roles']);
        Schema::dropIfExists($tableNames['permissions']);
    }
};
