<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Services;

use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Context Resolver Service
 * 
 * Resolves authentication context from current request or guard.
 */
class ContextResolver
{
    /**
     * Resolve context from current request
     * 
     * @param Request|null $request Current request
     * @return AuthContext
     */
    public function resolveFromRequest(?Request $request = null): AuthContext
    {
        $request = $request ?? request();
        
        if ($request === null) {
            return AuthContext::default();
        }

        $guard = Auth::getDefaultDriver();
        if (method_exists($request, 'user') && $request->user()) {
            $guard = Auth::getDefaultDriver();
        }

        $host = $request->getHost();
        $domain = $this->extractDomain($host);

        $type = $request->is('admin*') ? AuthContext::TYPE_ADMIN : AuthContext::TYPE_MAIN;

        return AuthContext::create($type, $guard, $domain);
    }

    /**
     * Resolve context from guard name
     * 
     * @param string $guardName
     * @return AuthContext
     */
    public function resolveFromGuard(string $guardName): AuthContext
    {
        return AuthContext::fromGuard($guardName);
    }

    /**
     * Resolve context from explicit values
     * 
     * @param string $type Context type (main, admin)
     * @param string $guardName Guard name
     * @param string|null $domain Domain name
     * @return AuthContext
     */
    public function resolve(
        string $type,
        string $guardName = 'web',
        ?string $domain = null
    ): AuthContext {
        return AuthContext::create($type, $guardName, $domain);
    }

    /**
     * Get default context
     * 
     * @return AuthContext
     */
    public function getDefault(): AuthContext
    {
        return AuthContext::default();
    }

    /**
     * Extract domain from host
     * 
     * @param string $host
     * @return string|null
     */
    private function extractDomain(string $host): ?string
    {
        $parts = explode('.', $host);
        
        if (count($parts) >= 2) {
            return implode('.', array_slice($parts, -2));
        }
        
        return $host;
    }
}
