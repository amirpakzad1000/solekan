<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensure Main Domain Middleware
 * 
 * Ensures that routes are only accessible on the main domain (studiobarg.test).
 * This middleware provides an additional safety layer for admin routes.
 */
class EnsureMainDomain
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $mainDomain = config('app.domain', 'studiobarg.test');
        
        // Check if we're on main domain
        // In local environment, accept localhost and 127.0.0.1 as main domain
        $isLocal = app()->environment(['local', 'testing']);
        $isMainDomain = $host === $mainDomain 
            || ($isLocal && ($host === 'localhost' || $host === '127.0.0.1'));
        
        // If not on main domain, abort with 404
        // This prevents admin routes from being accessible on pro subdomain
        if (!$isMainDomain) {
            abort(404, 'Route not found for this domain. Admin routes are only accessible on main domain.');
        }
        
        return $next($request);
    }
}

