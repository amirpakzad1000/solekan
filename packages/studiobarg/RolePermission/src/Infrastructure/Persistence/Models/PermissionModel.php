<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Studiobarg\RolePermission\Domain\Entities\Permission as PermissionEntity;

/**
 * Permission Model
 *
 * Infrastructure Eloquent model extending Spatie Permission model.
 * Feature-specific permissions are registered via PermissionRegistryInterface.
 */
class PermissionModel extends SpatiePermission
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    public const PERMISSION_SUPER_ADMIN = PermissionEntity::PERMISSION_SUPER_ADMIN;
    public const PERMISSION_MANAGE_ROLE_PERMISSION = PermissionEntity::PERMISSION_MANAGE_ROLE_PERMISSION;

    protected $fillable = [
        'name',
        'guard_name',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
