<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Presentation\Http\Requests\ProfileUpdateRequest;
use Studiobarg\User\Presentation\Http\Requests\UploadAvatarRequest;

class ProfileController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly UserRepositoryInterface $userRepo
    ) {
        $this->middleware('auth:web');
    }

    /**
     * Show the profile edit form.
     *
     * @throws AuthorizationException
     */
    public function edit(Request $request): View
    {
        $this->authorize('editProfile', UserModel::class);

        return view('User::Front.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Upload or update the user's profile photo.
     *
     * @throws AuthorizationException
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     */
    public function upload(UploadAvatarRequest $request): JsonResponse
    {
        $this->authorize('editProfile', UserModel::class);

        $user = $request->user();
        $file = $request->file('avatar') ?: $request->file('profile_photo');

        // حذف عکس قبلی (در صورت وجود)
        $user->clearMediaCollection('avatar');

        // ذخیره عکس جدید در Media Library
        $user->addMedia($file)->toMediaCollection('avatar');

        return response()->json([
            'message' => 'عکس پروفایل با موفقیت به‌روزرسانی شد!',
            'image_url' => $user->getFirstMediaUrl('avatar', 'preview') ?: $user->avatar_url,
        ]);
    }

    /**
     * Update user profile data.
     *
     * @throws AuthorizationException
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $this->authorize('editProfile', UserModel::class);

        $this->userRepo->updateProfile($request);

        return redirect()->back()->with('success', 'اطلاعات پروفایل با موفقیت به‌روزرسانی شد.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::guard('web')->logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'حساب کاربری با موفقیت حذف شد.');
    }
}
