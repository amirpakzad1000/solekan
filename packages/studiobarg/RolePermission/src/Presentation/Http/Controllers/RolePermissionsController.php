<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Presentation\Http\Controllers;

use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Illuminate\View\View;
use Studiobarg\RolePermission\Application\Commands\CreateRoleCommand;
use Studiobarg\RolePermission\Application\Commands\DeleteRoleCommand;
use Studiobarg\RolePermission\Application\Commands\UpdateRoleCommand;
use Studiobarg\RolePermission\Application\DTOs\CreateRoleDTO;
use Studiobarg\RolePermission\Application\DTOs\UpdateRoleDTO;
use Studiobarg\RolePermission\Application\Handlers\CreateRoleHandler;
use Studiobarg\RolePermission\Application\Handlers\DeleteRoleHandler;
use Studiobarg\RolePermission\Application\Handlers\GetAllPermissionsHandler;
use Studiobarg\RolePermission\Application\Handlers\GetAllRolesHandler;
use Studiobarg\RolePermission\Application\Handlers\GetRoleByIdHandler;
use Studiobarg\RolePermission\Application\Handlers\UpdateRoleHandler;
use Studiobarg\RolePermission\Application\Queries\GetAllPermissionsQuery;
use Studiobarg\RolePermission\Application\Queries\GetAllRolesQuery;
use Studiobarg\RolePermission\Application\Queries\GetRoleByIdQuery;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;
use Studiobarg\RolePermission\Presentation\Http\Requests\RoleRequest;
use Studiobarg\RolePermission\Presentation\Http\Requests\RoleUpdateRequest;
use Studiobarg\RolePermission\Presentation\ViewModels\RoleFormViewModel;

final class RolePermissionsController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CreateRoleHandler $createRoleHandler,
        private readonly UpdateRoleHandler $updateRoleHandler,
        private readonly DeleteRoleHandler $deleteRoleHandler,
        private readonly GetAllRolesHandler $getAllRolesHandler,
        private readonly GetRoleByIdHandler $getRoleByIdHandler,
        private readonly GetAllPermissionsHandler $getAllPermissionsHandler,
        private readonly ContextResolver $contextResolver,
        private readonly ?PermissionRegistryInterface $permissionRegistry = null
    ) {
    }

    /**
     * Display role listings and role creation view.
     *
     * @throws AuthorizationException
     */
    public function index(Request $request): View
    {
        $this->authorize('index', RoleModel::class);

        $context = $this->contextResolver->resolveFromRequest($request);

        $roles = $this->getAllRolesHandler->handle(new GetAllRolesQuery(context: $context));
        $permissions = $this->getAllPermissionsHandler->handle(new GetAllPermissionsQuery(context: $context));
        $viewModel = RoleFormViewModel::forCreate($permissions, $this->permissionRegistry);

        return view('RolePermissions::index', compact('roles', 'viewModel'));
    }

    /**
     * Store a newly created role.
     *
     * @throws AuthorizationException
     */
    public function store(RoleRequest $request): RedirectResponse
    {
        $this->authorize('create', RoleModel::class);

        $context = $this->contextResolver->resolveFromRequest($request);
        $permissions = $request->validated('permissions');
        $guardName = $context->getGuardName();
        $this->authorizeRoleMutation($request, $guardName, $request->validated('name'), $permissions);

        $dto = CreateRoleDTO::fromArray([
            'name'        => $request->input('name'),
            'permissions' => $permissions,
            'guard_name'  => $guardName,
            'context'     => $context,
        ]);

        DB::transaction(fn () => $this->createRoleHandler->handle(new CreateRoleCommand($dto)));

        Log::info('Security Audit: Role created', [
            'admin_id'          => auth()->id(),
            'role_name'         => $dto->name->getValue(),
            'permissions_count' => count($permissions),
            'ip'                => $request->ip(),
            'user_agent'        => $request->userAgent(),
        ]);

        return redirect()->route('role-permissions.index')
            ->with('success', 'نقش کاربری با موفقیت ایجاد شد.');
    }

    /**
     * Show form for editing an existing role.
     *
     * @throws AuthorizationException
     */
    public function edit(string $roleId, Request $request): View|RedirectResponse
    {
        $roleModel = RoleModel::findOrFail($roleId);
        $this->authorize('edit', $roleModel);
        $this->authorizeRoleMutation($request, $this->contextResolver->resolveFromRequest($request)->getGuardName(), $roleModel->name, [], $roleModel);

        try {
            $roleDto = $this->getRoleByIdHandler->handle(new GetRoleByIdQuery($roleId));
            $context = $this->contextResolver->resolveFromRequest($request);
            $permissions = $this->getAllPermissionsHandler->handle(new GetAllPermissionsQuery(context: $context));

            $viewModel = RoleFormViewModel::forEdit($roleDto, $permissions, $this->permissionRegistry);

            return view('RolePermissions::edit', compact('viewModel'));
        } catch (Exception) {
            return redirect()->route('role-permissions.index')
                ->with('error', 'نقش موردنظر یافت نشد.');
        }
    }

    /**
     * Update existing role and synchronize permissions.
     *
     * @throws AuthorizationException
     */
    public function update(string $id, RoleUpdateRequest $request): RedirectResponse
    {
        $roleModel = RoleModel::findOrFail($id);
        $this->authorize('edit', $roleModel);

        $context = $this->contextResolver->resolveFromRequest($request);
        $permissions = $request->validated('permissions');
        $guardName = $context->getGuardName();
        $this->authorizeRoleMutation($request, $guardName, $request->validated('name'), $permissions, $roleModel);

        $dto = UpdateRoleDTO::fromArray([
            'id'          => $id,
            'name'        => $request->input('name'),
            'permissions' => $permissions,
            'guard_name'  => $guardName,
            'context'     => $context,
        ]);

        DB::transaction(fn () => $this->updateRoleHandler->handle(new UpdateRoleCommand($dto)));

        Log::info('Security Audit: Role updated', [
            'admin_id'          => auth()->id(),
            'role_id'           => $id,
            'role_name'         => $dto->name->getValue(),
            'permissions_count' => count($permissions),
            'ip'                => $request->ip(),
            'user_agent'        => $request->userAgent(),
        ]);

        return redirect()->route('role-permissions.index')
            ->with('success', 'نقش کاربری با موفقیت بروزرسانی شد.');
    }

    /**
     * Delete an existing role.
     *
     * @throws AuthorizationException
     */
    public function destroy(string $roleId): JsonResponse|RedirectResponse
    {
        $roleModel = RoleModel::findOrFail($roleId);
        $this->authorize('delete', $roleModel);
        $this->authorizeRoleMutation(request(), $this->contextResolver->resolveFromRequest(request())->getGuardName(), $roleModel->name, [], $roleModel);

        try {
            $this->deleteRoleHandler->handle(new DeleteRoleCommand($roleId));

            Log::warning('Security Audit: Role deleted', [
                'admin_id'   => auth()->id(),
                'role_id'    => $roleId,
                'role_name'  => $roleModel->name,
                'ip'         => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            if (!request()->expectsJson() && !request()->ajax()) {
                return redirect()->route('role-permissions.index')->with('success', 'عملیات با موفقیت انجام شد.');
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'عملیات با موفقیت انجام شد.',
            ]);
        } catch (Exception $e) {
            if (!request()->expectsJson() && !request()->ajax()) {
                return back()->withErrors(['role' => 'حذف نقش امکان‌پذیر نیست.']);
            }

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Explicit checks are required even if a host Gate::before grants super-admin access.
     */
    private function authorizeRoleMutation(Request $request, string $guard, string $name, array $permissions, ?RoleModel $role = null): void
    {
        $protected = array_map(static fn ($value) => strtolower(trim((string) $value)), (array) config('role-permission.protected_roles', ['super admin']));
        $protected[] = strtolower(trim((string) config('role-permission.super_admin_role', 'super admin')));
        foreach (array_filter([$name, $role?->name]) as $candidate) {
            abort_if(RoleName::fromString($candidate)->isSuperAdmin() || in_array(strtolower(trim($candidate)), $protected, true), 403);
        }
        abort_if($role && $role->guard_name !== $guard, 403);

        $superPermission = (string) config('role-permission.super_admin_permission', 'super admin');
        abort_if(in_array($superPermission, $permissions, true), 403);

        $actor = $request->user();
        abort_unless($actor, 403);
        // Existing high-privilege roles cannot be changed/deleted by a lower-privileged manager.
        $affected = array_unique(array_merge($permissions, $role?->permissions->pluck('name')->all() ?? []));
        foreach ($affected as $permission) {
            abort_unless(Gate::forUser($actor)->allows($permission), 403);
        }
    }
}
