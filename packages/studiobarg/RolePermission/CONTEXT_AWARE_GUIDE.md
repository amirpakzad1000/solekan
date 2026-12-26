# Context-Aware Role & Permission Management Guide

## 📖 Overview

The RolePermission module has been enhanced with **context-aware** functionality, allowing proper isolation of roles and permissions across multiple domains, subdomains, and authentication guards while maintaining 100% backward compatibility.

## 🎯 Key Concepts

### AuthContext

`AuthContext` is a value object that represents the authentication context for roles and permissions:

- **Type**: MAIN (default), PRO, ADMIN
- **Guard**: web, api, sanctum, etc.
- **Domain**: example.com, myapp.com, etc.
- **Subdomain**: pro, admin, api, etc.

### Context Isolation

Each context has its own isolated set of roles and permissions:
- Main domain roles don't leak into pro subdomain
- Pro subdomain roles are separate from admin
- API guard roles are isolated from web guard

## 🚀 Quick Start

### Creating Contexts

```php
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

// Default context (main domain, web guard)
$context = AuthContext::default();

// From guard name
$context = AuthContext::fromGuard('api');

// From request (auto-detects subdomain)
$context = AuthContext::fromRequest('web', 'example.com', 'pro');

// Explicit creation
$context = AuthContext::create('pro', 'web', 'example.com', 'pro');
```

### Working with Contexts

```php
// Check context type
if ($context->isMain()) { /* ... */ }
if ($context->isPro()) { /* ... */ }
if ($context->isAdmin()) { /* ... */ }

// Get properties
$type = $context->getType(); // 'main', 'pro', 'admin'
$guard = $context->getGuardName(); // 'web', 'api', etc.
$domain = $context->getDomain(); // 'example.com' or null
$subdomain = $context->getSubdomain(); // 'pro', 'admin', or null

// Get unique key (for caching)
$key = $context->getKey(); // e.g., 'pro:web:example.com:pro'
```

## 💼 Usage Examples

### 1. In Controllers

```php
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;
use Studiobarg\RolePermission\Domain\Repositories\RoleRepositoryInterface;

class RoleController extends Controller
{
    public function __construct(
        private ContextResolver $contextResolver,
        private RoleRepositoryInterface $roleRepository
    ) {}
    
    public function index(Request $request)
    {
        // Auto-resolve context from request
        $context = $this->contextResolver->resolveFromRequest($request);
        
        // Get roles for this context only
        $roles = $this->roleRepository->allForContext($context);
        
        return view('roles.index', compact('roles'));
    }
    
    public function store(Request $request)
    {
        $context = $this->contextResolver->resolveFromRequest($request);
        
        // Create role in current context
        $role = Role::create(
            name: RoleName::fromString($request->input('name')),
            guardName: GuardName::fromString($context->getGuardName()),
            permissions: $request->input('permissions', []),
            context: $context
        );
        
        $this->roleRepository->save($role);
        
        return redirect()->route('roles.index');
    }
}
```

### 2. Using Middleware

```php
// In routes/web.php or module routes
use Studiobarg\RolePermission\Presentation\Http\Middleware\ResolveAuthContext;

Route::middleware([ResolveAuthContext::class])->group(function () {
    Route::get('/roles', [RoleController::class, 'index']);
    Route::post('/roles', [RoleController::class, 'store']);
});

// In controller - access resolved context
public function index(Request $request)
{
    $context = ResolveAuthContext::getContext($request);
    
    // Context is already resolved by middleware
    $roles = $this->roleRepository->allForContext($context);
    
    return view('roles.index', compact('roles'));
}
```

### 3. Context-Aware Caching

```php
use Studiobarg\RolePermission\Infrastructure\Services\ContextAwareCacheService;

class RoleService
{
    public function __construct(
        private ContextAwareCacheService $cache,
        private RoleRepositoryInterface $roleRepository
    ) {}
    
    public function getRolesForContext(AuthContext $context): array
    {
        // Try to get from cache first
        $roles = $this->cache->getRoles($context);
        
        if ($roles === null) {
            // Cache miss - fetch from database
            $roles = $this->roleRepository->allForContext($context);
            
            // Store in cache (1 hour)
            $this->cache->putRoles($context, $roles, 3600);
        }
        
        return $roles;
    }
    
    public function clearCache(AuthContext $context): void
    {
        // Invalidate cache for this context only
        $this->cache->forgetRoles($context);
        $this->cache->forgetPermissions($context);
    }
}
```

### 4. In Service Classes

```php
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

class UserManagementService
{
    public function assignRoleToUser(User $user, string $roleName): void
    {
        // Get context from user's guard
        $context = AuthContext::fromGuard($user->guard_name ?? 'web');
        
        // Find role in this context
        $role = $this->roleRepository->findByNameForContext($roleName, $context);
        
        if ($role === null) {
            throw new RoleNotFoundException($roleName, $context->getKey());
        }
        
        $user->assignRole($roleName);
    }
}
```

### 5. Multi-Context Operations

```php
class SyncRolesAcrossContextsJob
{
    public function handle()
    {
        // Sync roles from main to pro
        $mainContext = AuthContext::default();
        $proContext = AuthContext::create('pro', 'web');
        
        $mainRoles = $this->roleRepository->allForContext($mainContext);
        
        foreach ($mainRoles as $mainRole) {
            // Check if exists in pro context
            $exists = $this->roleRepository->nameExistsForContext(
                $mainRole->getNameValue(),
                $proContext
            );
            
            if (!$exists) {
                // Create in pro context
                $proRole = Role::create(
                    name: $mainRole->getName(),
                    guardName: $mainRole->getGuardName(),
                    permissions: $mainRole->getPermissions(),
                    context: $proContext
                );
                
                $this->roleRepository->save($proRole);
            }
        }
    }
}
```

## 🔒 Authorization with Context

### Context-Aware Policies

The `RolePermissionPolicy` automatically resolves context and enforces context-based authorization:

```php
// In controller - policy automatically uses context
$this->authorize('edit', $role);

// Policy checks:
// 1. User has permission to manage roles
// 2. User can access the role's context
// 3. Role belongs to the same guard as user's context
```

### Custom Authorization

```php
Gate::define('manage-pro-roles', function (User $user) use ($contextResolver) {
    $context = $contextResolver->resolveFromRequest(request());
    
    // Only allow in pro context
    if (!$context->isPro()) {
        return false;
    }
    
    return $user->hasPermissionTo('manage-roles');
});
```

## 🧪 Testing

### Unit Tests

```php
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/** @test */
public function it_creates_roles_in_different_contexts()
{
    $mainContext = AuthContext::default();
    $proContext = AuthContext::create('pro', 'web');
    
    $mainRole = Role::create(
        name: RoleName::fromString('admin'),
        guardName: GuardName::fromString('web'),
        permissions: [],
        context: $mainContext
    );
    
    $proRole = Role::create(
        name: RoleName::fromString('admin'),
        guardName: GuardName::fromString('web'),
        permissions: [],
        context: $proContext
    );
    
    $this->roleRepository->save($mainRole);
    $this->roleRepository->save($proRole);
    
    // Both can coexist with same name in different contexts
    $this->assertNotEquals($mainRole->getId(), $proRole->getId());
}
```

### Feature Tests

```php
/** @test */
public function it_isolates_roles_between_contexts()
{
    // Create role in main context
    $this->actingAs($this->mainUser)
        ->post('/roles', [
            'name' => 'manager',
            'permissions' => ['manage-users']
        ])
        ->assertSuccessful();
    
    // Switch to pro context (simulate subdomain)
    $this->get('https://pro.example.com/roles')
        ->assertDontSee('manager'); // Should not see main context role
}
```

## 📊 Performance Considerations

### Caching Strategy

```php
// Roles are cached per context
$mainRoles = $cache->getRoles(AuthContext::default());
$proRoles = $cache->getRoles(AuthContext::create('pro', 'web'));

// Cache keys are context-specific:
// - main:web:all
// - pro:web:all
```

### Query Optimization

```php
// Context-aware queries filter by guard
// This reduces the result set at the database level
$roles = RoleModel::where('guard_name', $context->getGuardName())
    ->with('permissions')
    ->get();
```

## 🔄 Backward Compatibility

All existing code continues to work without modification:

```php
// Old code (still works)
$role = $roleRepository->findByName('admin', 'web');
$allRoles = $roleRepository->all();

// Behind the scenes:
// - Default context (main:web) is used
// - Legacy methods delegate to context-aware methods
// - No database schema changes required
```

## 🚨 Common Pitfalls

### 1. Forgetting Context in Custom Queries

❌ **Wrong:**
```php
// This bypasses context isolation
$roles = RoleModel::all();
```

✅ **Correct:**
```php
$context = $this->contextResolver->resolveFromRequest($request);
$roles = $this->roleRepository->allForContext($context);
```

### 2. Mixing Contexts

❌ **Wrong:**
```php
$mainRole = $this->roleRepository->findByNameForContext('admin', $mainContext);
$user->assignRole($mainRole->getName()); // User might be in pro context!
```

✅ **Correct:**
```php
$userContext = AuthContext::fromGuard($user->guard_name ?? 'web');
$role = $this->roleRepository->findByNameForContext('admin', $userContext);
$user->assignRole($role->getName());
```

### 3. Cache Key Collisions

❌ **Wrong:**
```php
Cache::put('roles', $roles); // Same key for all contexts!
```

✅ **Correct:**
```php
$this->cacheService->putRoles($context, $roles); // Context-specific key
```

## 📚 API Reference

### ContextResolver

```php
interface ContextResolver
{
    public function resolveFromRequest(?Request $request): AuthContext;
    public function resolveFromGuard(string $guardName): AuthContext;
    public function resolve(string $type, string $guardName, ?string $domain, ?string $subdomain): AuthContext;
    public function getDefault(): AuthContext;
}
```

### Repository Context-Aware Methods

```php
interface RoleRepositoryInterface
{
    // New context-aware methods
    public function allForContext(AuthContext $context): array;
    public function findByNameForContext(string $name, AuthContext $context): ?Role;
    public function nameExistsForContext(string $name, AuthContext $context, ?string $excludeId = null): bool;
    
    // Legacy methods (still supported)
    public function all(): array;
    public function findByName(string $name, string $guardName = 'web'): ?Role;
    public function nameExists(string $name, string $guardName, ?string $excludeId = null): bool;
}
```

### Cache Service

```php
interface ContextAwareCacheService
{
    public function getRoles(AuthContext $context): ?array;
    public function putRoles(AuthContext $context, array $roles, ?int $ttl = null): bool;
    public function getPermissions(AuthContext $context): ?array;
    public function putPermissions(AuthContext $context, array $permissions, ?int $ttl = null): bool;
    public function forgetRoles(AuthContext $context): bool;
    public function forgetPermissions(AuthContext $context): bool;
    public function clearAll(): bool;
}
```

## 🎓 Best Practices

1. **Always resolve context early** in the request lifecycle (use middleware)
2. **Use context-aware repository methods** for new code
3. **Cache with context keys** to avoid cross-context leakage
4. **Test multi-context scenarios** thoroughly
5. **Document context requirements** in your code
6. **Use type hints** for AuthContext parameters

## 🔮 Future Enhancements

- Context-based rate limiting
- Context-aware audit logging
- Multi-tenant role templates
- Context migration tools
- GraphQL context support

---

**For more information, see:**
- `Domain/ValueObjects/AuthContext.php`
- `Infrastructure/Services/ContextResolver.php`
- `Tests/Feature/ContextAwareRolesTest.php`

