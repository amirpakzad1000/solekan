# RolePermission Module

## Overview

The RolePermission module provides a comprehensive, context-aware role and permission management system built with DDD (Domain-Driven Design) and CQRS patterns.

## Features

- ✅ **Context-Aware**: Isolated roles/permissions per domain, subdomain, and guard
- ✅ **Multi-Domain Safe**: Production-ready for multi-tenant systems
- ✅ **DDD Architecture**: Clean separation of concerns
- ✅ **CQRS Pattern**: Command/Query separation for better scalability
- ✅ **100% Backward Compatible**: Legacy code works without changes
- ✅ **Cached**: Context-aware caching for performance
- ✅ **Type-Safe**: Full PHP 8.1+ type hints
- ✅ **Tested**: Comprehensive test coverage

## Installation

The module is already registered in the application. No additional installation required.

## Quick Start

### Basic Usage (Legacy - Still Supported)

```php
use Studiobarg\RolePermission\Domain\Repositories\RoleRepositoryInterface;

// Inject repository
public function __construct(
    private RoleRepositoryInterface $roleRepository
) {}

// Get all roles
$roles = $this->roleRepository->all();

// Find role by name
$role = $this->roleRepository->findByName('admin', 'web');
```

### Context-Aware Usage (Recommended)

```php
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;
use Studiobarg\RolePermission\Domain\Repositories\RoleRepositoryInterface;

public function __construct(
    private ContextResolver $contextResolver,
    private RoleRepositoryInterface $roleRepository
) {}

public function index(Request $request)
{
    // Resolve context from request
    $context = $this->contextResolver->resolveFromRequest($request);
    
    // Get roles for this context only
    $roles = $this->roleRepository->allForContext($context);
    
    return view('roles.index', compact('roles'));
}
```

## Architecture

```
RolePermission/
├── Domain/                    # Business Logic
│   ├── Entities/             # Role, Permission entities
│   ├── ValueObjects/         # AuthContext, RoleName, etc.
│   ├── Repositories/         # Repository interfaces
│   ├── Services/             # Domain services
│   └── Events/               # Domain events
│
├── Application/              # Use Cases (CQRS)
│   ├── Commands/            # Write operations
│   ├── Queries/             # Read operations
│   ├── Handlers/            # Command/Query handlers
│   └── DTOs/                # Data transfer objects
│
├── Infrastructure/          # Technical Implementation
│   ├── Persistence/        # Database, Eloquent
│   ├── Services/           # Context resolver, cache
│   └── Database/           # Migrations, seeders
│
├── Presentation/           # UI/API Layer
│   ├── Controllers/       # HTTP controllers
│   ├── Requests/          # Form requests
│   ├── Policies/          # Authorization policies
│   ├── Middleware/        # HTTP middleware
│   └── Views/             # Blade templates
│
└── Tests/                 # Test suite
    └── Feature/          # Feature tests
```

## Documentation

- **[Context-Aware Guide](CONTEXT_AWARE_GUIDE.md)** - Complete guide for context-aware functionality
- **[API Reference](CONTEXT_AWARE_GUIDE.md#-api-reference)** - Full API documentation
- **[Examples](CONTEXT_AWARE_GUIDE.md#-usage-examples)** - Code examples and patterns

## Key Components

### AuthContext

Represents the authentication context (domain, subdomain, guard):

```php
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

// Default (main domain, web guard)
$context = AuthContext::default();

// From guard
$context = AuthContext::fromGuard('api');

// From request (auto-detect subdomain)
$context = AuthContext::fromRequest('web', 'example.com', 'pro');
```

### ContextResolver

Resolves context from various sources:

```php
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;

$context = $this->contextResolver->resolveFromRequest($request);
$context = $this->contextResolver->resolveFromGuard('api');
$context = $this->contextResolver->getDefault();
```

### Context-Aware Repositories

All repositories support context-aware operations:

```php
// Context-aware methods
$roles = $roleRepository->allForContext($context);
$role = $roleRepository->findByNameForContext('admin', $context);
$exists = $roleRepository->nameExistsForContext('admin', $context);

// Legacy methods (still supported)
$roles = $roleRepository->all();
$role = $roleRepository->findByName('admin', 'web');
```

### Cache Service

Context-isolated caching:

```php
use Studiobarg\RolePermission\Infrastructure\Services\ContextAwareCacheService;

$cache->putRoles($context, $roles);
$roles = $cache->getRoles($context);
$cache->forgetRoles($context);
```

## Testing

Run tests:

```bash
php artisan test modules/studiobarg/RolePermission
```

## Migration from Legacy Code

No migration required! All existing code continues to work:

```php
// Old code - still works
$role = $roleRepository->findByName('admin', 'web');

// Behind the scenes:
// - Uses default context (main:web)
// - Delegates to context-aware method
// - No breaking changes
```

To adopt context-aware features gradually:

1. Add `ContextResolver` to your services
2. Use `allForContext()` instead of `all()`
3. Pass `context` parameter when creating roles/permissions
4. Apply `ResolveAuthContext` middleware to routes

## Configuration

Default settings in `config/permission.php`:

```php
return [
    'models' => [
        'permission' => PermissionModel::class,
        'role' => RoleModel::class,
    ],
    'cache' => [
        'expiration_time' => 3600, // 1 hour
    ],
];
```

## Security

- Context isolation prevents cross-domain access
- Guard-based filtering at database level
- Policy-based authorization with context checks
- Super admin bypass for multi-context management

## Performance

- Context-aware caching reduces database queries
- Eager loading of relationships
- Guard filtering in SQL queries
- Singleton services for efficiency

## Support

For issues, questions, or contributions, please contact the development team.

## License

Proprietary - All rights reserved.

---

**Version:** 2.0.0 (Context-Aware)  
**Last Updated:** 2025
**Maintainer:** Studio Barg Development Team

