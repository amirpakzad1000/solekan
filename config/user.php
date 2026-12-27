<?php

declare(strict_types=1);

return [
    'load_migrations' => true,
    // Solekan owns the explicit admin route composition in routes/admin.php.
    'routes' => ['web' => true, 'admin' => false, 'api' => false],
    'legacy_web_routes' => false,
    'registration_enabled' => false,
    'redirects' => ['admin_home' => 'admin.dashboard', 'user_home' => 'user.panel.dashboard'],
    'redirect_after_login' => 'admin.dashboard',
    'admin_layout' => 'admin.layouts.app',
];
