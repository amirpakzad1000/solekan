<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;

/**
 * Resolve Auth Context Middleware
 * 
 * Automatically resolves the authentication context from the current request
 * and makes it available throughout the request lifecycle.
 * 
 * Usage:
 * - Apply to routes that need context-aware authorization
 * - Context is stored in request attributes for easy access
 * - Transparent to controllers and services
 */
class ResolveAuthContext
{
    public function __construct(
        private readonly ContextResolver $contextResolver
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): mixed
    {
        // Resolve context from current request
        $context = $this->contextResolver->resolveFromRequest($request);
        
        // Store context in request attributes for easy access
        $request->attributes->set('auth_context', $context);
        
        // Also store context key for logging/debugging
        $request->attributes->set('auth_context_key', $context->getKey());
        
        // Optional: Add context info to logs
        if (config('app.debug')) {
            logger()->debug('Auth context resolved', [
                'context_type' => $context->getType(),
                'guard' => $context->getGuardName(),
                'domain' => $context->getDomain(),
                'key' => $context->getKey(),
            ]);
        }
        
        return $next($request);
    }

    /**
     * Get resolved context from request
     * 
     * Helper method to retrieve context from request attributes.
     * Can be used in controllers, services, etc.
     * 
     * @param Request $request
     * @return AuthContext|null
     */
    public static function getContext(Request $request): ?AuthContext
    {
        return $request->attributes->get('auth_context');
    }

    /**
     * Check if context has been resolved for this request
     * 
     * @param Request $request
     * @return bool
     */
    public static function hasContext(Request $request): bool
    {
        return $request->attributes->has('auth_context');
    }
}

