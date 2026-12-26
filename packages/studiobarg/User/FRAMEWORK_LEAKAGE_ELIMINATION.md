# User Module - Framework Leakage Elimination

## Overview
This document describes the second phase of refactoring that eliminated all remaining framework/persistence leakage from the Application layer, achieving true framework independence while maintaining 100% backward compatibility.

## Problems Addressed

### Before
1. **Application services returned Eloquent models** (`UserModel`) instead of DTOs
2. **Application handlers returned Eloquent models** (`RegisterUserHandler` returned `UserModel`)
3. **PasswordResetService** accessed Infrastructure models directly
4. **Laravel events dispatched from Application** using framework-specific event classes

### After
- ✅ Application layer returns ONLY Domain entities or Application DTOs
- ✅ Zero Eloquent/UserModel references in Application
- ✅ Zero `use Illuminate\*` imports in Application
- ✅ All framework integration isolated in Infrastructure
- ✅ Presentation adapts DTOs to framework needs

## Changes Made

### 1. Application Layer - DTOs Created

**New DTOs**:
- `Application/DTOs/UserIdentityDTO.php`
  - Immutable DTO representing user identity
  - Created from Domain\Entities\User
  - Contains: id, name, email, mobile, username, status, verification timestamps

- `Application/DTOs/AuthResultDTO.php`
  - Result object for authentication operations
  - Contains: success flag, user DTO, message, optional token
  - Factory methods: `success()`, `failure()`

### 2. Application Layer - Interfaces Extended

**AuthManagerInterface** - Added `loginById()`:
```php
public function loginById(string $userId, string $guard = 'web', bool $remember = false): void;
```
Allows login by user ID without needing Domain entity or Model.

**New Interface - FrameworkAuthEventDispatcherInterface**:
```php
public function dispatchRegistered(string $userId): void;
```
Handles Laravel-specific auth events (like `Illuminate\Auth\Events\Registered`).

**New Interface - PasswordResetBrokerInterface**:
```php
public function sendVerificationCode(string $userId): void;
public function verifyCode(string $userId, int $code): bool;
```
Abstracts password reset operations from Infrastructure.

### 3. Application Services - Refactored to Return DTOs

**Updated Services**:
- `RegisterUserWithEmailService` → Returns `AuthResultDTO`
- `RegisterUserWithMobileService` → Returns `AuthResultDTO`
- `RegisterUserWithUsernameService` → Returns `AuthResultDTO`
- `PasswordResetService` → Returns `?UserIdentityDTO`

**Removed**:
- `Application/Services/RegisterUserService.php` (redundant, unused)

### 4. Application Handlers - Refactored to Return DTOs

**RegisterUserHandler**:
- Before: Returned `UserModel`
- After: Returns `UserIdentityDTO`
- Uses `FrameworkAuthEventDispatcherInterface` for Laravel events

### 5. Infrastructure Layer - New Implementations

**LaravelFrameworkAuthEventDispatcher**:
- Implements `FrameworkAuthEventDispatcherInterface`
- Loads UserModel by ID and dispatches `Illuminate\Auth\Events\Registered`
- Keeps Laravel event system working

**LaravelPasswordResetBroker**:
- Implements `PasswordResetBrokerInterface`
- Wraps `VerifyCodeService` and UserModel notification logic
- Isolates all password reset infrastructure

**LaravelAuthManager** - Enhanced:
- Added `loginById()` implementation
- Loads UserModel by ID and performs login

### 6. Presentation Layer - Adapter Pattern

**New Adapter - UserModelResolver**:
```php
class UserModelResolver
{
    public function resolveById(string $userId): ?UserModel
}
```

**Purpose**:
- Controllers receive DTOs from Application
- When framework integration requires UserModel (guards, policies, role checks), use resolver
- Keeps Eloquent model usage in Presentation only

**Updated Controllers**:
- `RegisterUserController` - Now injects `AuthManagerInterface`, uses `loginById()`
- `PasswordResetLinkController` - Receives `UserIdentityDTO`, uses `AuthManagerInterface`
- `LoginController` - Uses `UserModelResolver` for guard detection (backward compatibility)

### 7. Service Provider - New Bindings

Added to `UserServiceProvider`:
```php
FrameworkAuthEventDispatcherInterface → LaravelFrameworkAuthEventDispatcher
PasswordResetBrokerInterface → LaravelPasswordResetBroker
```

## Architecture Boundaries

### Application Layer
```
Returns:
  ✅ AuthResultDTO
  ✅ UserIdentityDTO
  ✅ Domain entities
  ✅ Primitives (string/int/bool/array)

Never Returns:
  ❌ UserModel (Eloquent)
  ❌ OtpLog (Eloquent)
  ❌ Any Infrastructure types

Dependencies:
  ✅ Domain contracts
  ✅ Application contracts
  ❌ Infrastructure classes
  ❌ Illuminate\* (zero imports)
```

### Presentation Layer
```
Receives:
  ✅ DTOs from Application
  
May Use:
  ✅ UserModelResolver (when framework integration needs models)
  ✅ AuthManagerInterface (framework-agnostic)
  
Responsibility:
  - Adapt DTOs to framework needs
  - HTTP/View concerns
  - NO business logic
```

### Infrastructure Layer
```
Contains:
  ✅ All Eloquent models
  ✅ All Laravel-specific implementations
  ✅ Event dispatchers
  ✅ Auth integrations
  ✅ Notification/Mail/SMS
  
Implements:
  ✅ Application contracts
  ✅ Domain interfaces
```

## Backward Compatibility

All existing behavior preserved:
- ✅ All routes work unchanged
- ✅ All views work unchanged
- ✅ Auth guards (web/api/pro) work unchanged
- ✅ `Illuminate\Auth\Events\Registered` still fires for listeners
- ✅ Role-based guard detection works
- ✅ OTP flows unchanged
- ✅ Password reset flows unchanged
- ✅ API responses unchanged

## Verification

**Application Layer Purity**:
```
UserModel/Eloquent references: 0
Illuminate\* imports: 0
```

**Test Commands**:
```bash
# Search for framework leaks
rg "use Illuminate" modules/studiobarg/User/src/Application
rg "UserModel|Eloquent" modules/studiobarg/User/src/Application

# Should return: No matches
```

## Benefits Achieved

1. **True Framework Independence**: Application can be tested without Laravel
2. **DTO-Based Contracts**: Clear, typed interfaces between layers
3. **Presentation Flexibility**: Can swap UI frameworks without touching Application
4. **Infrastructure Swappable**: Can replace Laravel with another framework
5. **Clean Dependencies**: Arrows point inward (Dependency Inversion)

## Pattern: DTO Flow

```
Controller (Presentation)
    ↓ calls
Application Service
    ↓ returns
AuthResultDTO / UserIdentityDTO
    ↓ received by
Controller
    ↓ uses (if needed)
UserModelResolver → UserModel
    ↓ for
Auth::login() / Guard detection / Role checks
```

## Next Steps (Optional Future Improvements)

1. Create API token generation in AuthManagerInterface for API guard support
2. Add more granular auth events (LoginSuccessful, LoginFailed) with DTOs
3. Introduce Result<T, E> monad for richer error handling
4. Add Domain events to User entity methods and dispatch from Application
