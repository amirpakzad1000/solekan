<?php

declare(strict_types=1);

return [
    'load_migrations' => true,
    'routes' => ['web' => true, 'admin' => false, 'api' => false],
    'legacy_web_routes' => false,
    'registration_enabled' => false,
    'redirects' => ['admin_home' => 'user.panel.dashboard', 'user_home' => 'user.panel.dashboard'],
    'redirect_after_login' => 'user.panel.dashboard',
];
