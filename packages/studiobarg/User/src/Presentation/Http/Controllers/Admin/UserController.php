<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Admin;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Studiobarg\User\Application\Commands\CreateUserCommand;
use Studiobarg\User\Application\Handlers\CreateUserHandler;
use Studiobarg\User\Application\Handlers\UpdateUserHandler;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Exceptions\UnauthorizedRoleAssignmentException;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Presentation\Http\Requests\AddRoleRequest;
use Studiobarg\User\Presentation\Http\Requests\CreateUserRequest;
use Studiobarg\User\Presentation\Http\Requests\UpdateProfileInformationRequest;
use Studiobarg\User\Presentation\Http\Requests\UpdateUserRequest;
use Studiobarg\User\Presentation\Http\Requests\UploadAvatarRequest;
use Studiobarg\User\Presentation\ViewModels\UserFormViewModel;

/**
 * UserController (Admin Presentation Layer)
 *
 * Standalone DDD/CQRS controller with optional RolePermission integration
 * and strict privilege-escalation guards.
 */
class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly UserRepositoryInterface $userRepo,
        private readonly CreateUserHandler $createUserHandler,
        private readonly UpdateUserHandler $updateUserHandler
    ) {
    }

    public function index(): View
    {
        $this->authorize('index', UserModel::class);

        $query = UserModel::query();
        if (method_exists(UserModel::class, 'roles')) {
            $query->with('roles');
        }

        $users = $query->latest()->paginate(15);

        return view('User::Admin.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', UserModel::class);

        $viewModel = new UserFormViewModel();

        return view('User::Admin.create', compact('viewModel'));
    }

    public function store(CreateUserRequest $request): RedirectResponse
    {
        $this->authorize('create', UserModel::class);

        try {
            $roles = $request->validated('roles') ?? ($request->validated('role') ? [$request->validated('role')] : []);
            $this->guardSuperAdminRoleEscalation($roles);

            $command = new CreateUserCommand(
                name: $request->validated('name'),
                email: $request->validated('email'),
                password: $request->validated('password'),
                mobile: $request->validated('mobile'),
                username: $request->validated('username'),
                roles: $roles
            );

            $userDTO = $this->createUserHandler->handle($command);
            $userModel = UserModel::findOrFail($userDTO->id);

            $requestedStatus = (string) $request->validated('status', UserModel::STATUS_ACTIVE);
            if ($userModel->status !== $requestedStatus) {
                $userModel->status = $requestedStatus;
                $userModel->save();
            }

            if ($request->hasFile('avatar') && method_exists($userModel, 'addMedia')) {
                $userModel->clearMediaCollection('avatar');
                $userModel->addMedia($request->file('avatar'))->toMediaCollection('avatar');
            }

            if ($request->filled('bio')) {
                $userModel->bio = $request->validated('bio');
                $userModel->save();
            }

            return redirect()->route('admin.users.index')
                ->with('success', 'کاربر با موفقیت ایجاد شد.');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'خطا در ایجاد کاربر: ' . $e->getMessage());
        }
    }

    public function edit(string $userId): View
    {
        $this->authorize('edit', UserModel::class);

        $query = UserModel::query();
        if (method_exists(UserModel::class, 'roles')) {
            $query->with('roles');
        }

        $user = $query->findOrFail($userId);
        $viewModel = new UserFormViewModel($user);

        return view('User::Admin.edit', compact('user', 'viewModel'));
    }

    public function update(UpdateUserRequest $request, string $userId): RedirectResponse
    {
        $this->authorize('edit', UserModel::class);

        try {
            $user = UserModel::findOrFail($userId);
            $validated = $request->validated();
            $superAdminRole = (string) config('user.super_admin_role', 'super admin');
            $actor = auth()->user();
            $actorIsSuperAdmin = $actor && method_exists($actor, 'hasRole') && $actor->hasRole($superAdminRole);
            $targetIsSuperAdmin = method_exists($user, 'hasRole') && $user->hasRole($superAdminRole);

            // Prevent non-super-admins from modifying super-admin users or demoting status
            if ($targetIsSuperAdmin && !$actorIsSuperAdmin) {
                throw UnauthorizedRoleAssignmentException::forSuperAdminAssignment();
            }

            $roles = $request->validated('roles');
            if ($roles === null && $request->has('role')) {
                $roles = $request->validated('role') ? [$request->validated('role')] : [];
            }

            if (is_array($roles)) {
                $this->guardSuperAdminRoleEscalation($roles, $user);

                if (method_exists($user, 'syncRoles')) {
                    $user->syncRoles($roles);
                }
            }

            $avatarFile = $request->file('avatar') ?: $request->file('profile-img');
            if ($avatarFile && $avatarFile->isValid() && method_exists($user, 'addMedia')) {
                $user->clearMediaCollection('avatar');
                $user->addMedia($avatarFile)->toMediaCollection('avatar');
            }

            $this->updateUserHandler->handle($userId, $validated);

            if (array_key_exists('website', $validated)) {
                $user->website = $validated['website'];
            }
            if (array_key_exists('telegram', $validated)) {
                $user->telegram = $validated['telegram'];
            }
            if (array_key_exists('bio', $validated)) {
                $user->bio = $validated['bio'];
            }

            if ($user->isDirty()) {
                $user->save();
            }

            return redirect()->route('admin.users.index')
                ->with('success', 'اطلاعات کاربر با موفقیت به‌روزرسانی شد.');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'خطا در ویرایش کاربر: ' . $e->getMessage());
        }
    }

    public function destroy(string $userId): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', UserModel::class);

        $user = UserModel::findOrFail($userId);
        $superAdminRole = (string) config('user.super_admin_role', 'super admin');

        if ((string) auth()->id() === (string) $user->id) {
            if (!request()->expectsJson() && !request()->ajax()) {
                return redirect()->back()->with('error', 'امکان حذف حساب کاربری خودتان وجود ندارد.');
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'امکان حذف حساب کاربری خودتان وجود ندارد.',
            ], 422);
        }

        if (method_exists($user, 'hasRole') && $user->hasRole($superAdminRole)) {
            if (!request()->expectsJson() && !request()->ajax()) {
                return redirect()->back()->with('error', 'حذف حساب کاربری مدیر ارشد سیستم (Super Admin) مجاز نمی‌باشد.');
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'حذف حساب کاربری مدیر ارشد سیستم (Super Admin) مجاز نمی‌باشد.',
            ], 403);
        }

        $user->delete();

        if (!request()->expectsJson() && !request()->ajax()) {
            return redirect()->route('admin.users.index')
                ->with('success', 'عملیات با موفقیت انجام شد.');
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'عملیات با موفقیت انجام شد.',
        ]);
    }

    public function manualVerify(string $userId): JsonResponse|RedirectResponse
    {
        $this->authorize('manualVerify', UserModel::class);

        $user = UserModel::findOrFail($userId);
        $user->markEmailAsVerified();

        if (!request()->expectsJson() && !request()->ajax()) {
            return redirect()->back()
                ->with('success', 'ایمیل کاربر با موفقیت به صورت دستی تأیید شد.');
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'عملیات با موفقیت انجام شد.',
        ]);
    }

    public function addRole(AddRoleRequest $request, UserModel $user): RedirectResponse
    {
        $this->authorize('addRole', UserModel::class);

        $superAdminRole = strtolower(trim((string) config('user.super_admin_role', 'super admin')));
        $actor = auth()->user();
        $actorIsSuperAdmin = $actor && method_exists($actor, 'hasRole') && $actor->hasRole($superAdminRole);

        if (strtolower(trim((string) $request->role)) === $superAdminRole && !$actorIsSuperAdmin) {
            throw UnauthorizedRoleAssignmentException::forSuperAdminAssignment();
        }

        if (method_exists($user, 'assignRole')) {
            $user->assignRole($request->role);
        }

        return redirect()->route('admin.users.edit', $user->id)
            ->with('success', "نقش کاربری {$request->role} به کاربر {$user->name} اختصاص یافت.");
    }

    public function removeRole(string $userId, string $role): JsonResponse
    {
        $this->authorize('removeRole', UserModel::class);

        $user = UserModel::findOrFail($userId);
        $superAdminRole = strtolower(trim((string) config('user.super_admin_role', 'super admin')));
        $actor = auth()->user();
        $actorIsSuperAdmin = $actor && method_exists($actor, 'hasRole') && $actor->hasRole($superAdminRole);

        if (strtolower(trim($role)) === $superAdminRole && !$actorIsSuperAdmin) {
            return response()->json([
                'status'  => 'error',
                'message' => 'سلب نقش مدیر ارشد سیستم مجاز نمی‌باشد.',
            ], 403);
        }

        if (method_exists($user, 'removeRole')) {
            $user->removeRole($role);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'عملیات با موفقیت انجام شد.',
        ]);
    }

    public function profile(): View
    {
        $this->authorize('editProfile', UserModel::class);

        return view('User::Front.profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    public function updateProfile(UpdateProfileInformationRequest $request): RedirectResponse
    {
        $this->authorize('editProfile', UserModel::class);
        $this->userRepo->updateProfile($request);

        return redirect()->route('admin.users.profile')
            ->with('success', 'اطلاعات پروفایل با موفقیت به‌روزرسانی شد.');
    }

    public function userPhoto(UploadAvatarRequest $request): JsonResponse
    {
        $this->authorize('editProfile', UserModel::class);

        /** @var UserModel $user */
        $user = auth()->user();
        $file = $request->file('avatar') ?: $request->file('profile_photo');

        if ($file && $file->isValid() && method_exists($user, 'addMedia')) {
            $user->clearMediaCollection('avatar');
            $user->addMedia($file)->toMediaCollection('avatar');
        }

        return response()->json([
            'message'   => 'تصویر پروفایل با موفقیت به‌روزرسانی شد.',
            'image_url' => method_exists($user, 'getFirstMediaUrl')
                ? ($user->getFirstMediaUrl('avatar', 'preview') ?: $user->avatar_url)
                : null,
        ]);
    }

    /**
     * Prevent non-super-admins from assigning or stripping the protected super-admin role.
     *
     * @param array<int, string> $targetRoles
     */
    private function guardSuperAdminRoleEscalation(array $targetRoles, ?UserModel $targetUser = null): void
    {
        $superAdminRole = (string) config('user.super_admin_role', 'super admin');
        $normalizedSuperAdmin = strtolower(trim($superAdminRole));
        $actor = auth()->user();
        $actorIsSuperAdmin = $actor && method_exists($actor, 'hasRole') && $actor->hasRole($superAdminRole);

        if ($actorIsSuperAdmin) {
            return;
        }

        $wantsSuperAdmin = false;
        foreach ($targetRoles as $role) {
            if (strtolower(trim((string) $role)) === $normalizedSuperAdmin) {
                $wantsSuperAdmin = true;
                break;
            }
        }

        $currentlySuperAdmin = $targetUser !== null
            && method_exists($targetUser, 'hasRole')
            && $targetUser->hasRole($superAdminRole);

        if ($wantsSuperAdmin || $currentlySuperAdmin) {
            throw UnauthorizedRoleAssignmentException::forSuperAdminAssignment();
        }
    }
}
