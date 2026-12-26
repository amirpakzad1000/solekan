<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Role as SpatieRole;
use Studiobarg\RolePermission\Domain\Entities\Role as RoleEntity;

/**
 * Role Model
 *
 * Infrastructure Eloquent model extending Spatie Permission Role model.
 */
class RoleModel extends SpatieRole
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    public const ROLE_SUPER_ADMIN = RoleEntity::ROLE_SUPER_ADMIN;
    public const ROLE_ADMIN       = RoleEntity::ROLE_ADMIN;
    public const ROLE_USER        = RoleEntity::ROLE_USER;

    protected $fillable = [
        'name',
        'guard_name',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
