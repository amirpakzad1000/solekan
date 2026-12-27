<?php

namespace App\Providers;

use App\Support\IdentitySchema;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;
use Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Presentation\Http\Middleware\EnsureAdmin;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('solekan.admin', static fn (UserModel $user): bool =>
            $user->isActive() && EnsureAdmin::isAuthorized($user, 'web'));
        Gate::define('solekan.users', static fn (UserModel $user): bool =>
            $user->isActive() && $user->hasRole((string) config('user.super_admin_role', 'super admin'), 'web'));

        $registry = $this->app->make(SidebarMenuRegistryInterface::class);
        $registry->register(new SidebarMenuItemDto(
            key: 'solekan-dashboard', title: 'پیشخوان', icon: 'bi bi-grid-fill', route: 'admin.dashboard', order: 10,
        ));
        $registry->register(new SidebarMenuItemDto(
            key: 'solekan-users', title: 'کاربران', icon: 'bi bi-people-fill', route: 'admin.users.index',
            permission: 'solekan.users', order: 20,
            extra: ['active_patterns' => ['admin.users.index', 'admin.users.create', 'admin.users.edit']],
        ));
        $registry->register(new SidebarMenuItemDto(
            key: 'solekan-profile', title: 'حساب کاربری من', icon: 'bi bi-person-circle',
            route: 'admin.users.profile', order: 30,
        ));

        View::composer('admin.partials.sidebar', static function ($view): void {
            $items = app(SidebarMenuRegistryInterface::class)->getFilteredItems(auth()->user());
            $view->with('sidebarItems', array_filter($items, static fn (SidebarMenuItemDto $item): bool =>
                $item->key !== 'solekan-users' || Gate::allows('solekan.users')));
        });
        View::composer(['admin.layouts.app', 'admin.layouts.auth'], static function ($view): void {
            $assets = trim((string) config('solekan-admin.assets'), '/');
            $exists = static fn (string $path): bool => is_file(public_path($assets.'/'.$path));
            $rtl = $exists('plugins/global/plugins.bundle.rtl.css') && $exists('css/style.bundle.rtl.css');
            $css = $rtl
                ? ['plugins/global/plugins.bundle.rtl.css', 'css/style.bundle.rtl.css']
                : ['plugins/global/plugins.bundle.css', 'css/style.bundle.css'];
            $js = ['plugins/global/plugins.bundle.js', 'js/scripts.bundle.js'];
            $cssReady = $exists($css[0]) && $exists($css[1]);
            $jsReady = $exists($js[0]) && $exists($js[1]);
            $view->with([
                'adminAssetRoot' => $assets,
                'adminCss' => $cssReady ? $css : [],
                'adminJs' => $jsReady ? $js : [],
                'adminRtl' => $rtl,
                'adminAssetsReady' => $cssReady && $jsReady,
            ]);
        });

        Event::listen(MigrationsStarted::class, static function (MigrationsStarted $event): void {
            if ($event->method === 'up') {
                IdentitySchema::assertCompatible();
            }
        });
    }
}
