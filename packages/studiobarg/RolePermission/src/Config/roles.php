<?php

declare(strict_types=1);

use Studiobarg\RolePermission\Domain\Entities\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Core Role Keys Mapping
    |--------------------------------------------------------------------------
    */
    'super_admin'   => Role::ROLE_SUPER_ADMIN,
    'admin'         => Role::ROLE_ADMIN,
    'content_admin' => Role::ROLE_CONTENT_ADMIN,
    'author'        => Role::ROLE_AUTHOR,
    'seo_manager'   => Role::ROLE_SEO_MANAGER,
    'user'          => Role::ROLE_USER,
];
