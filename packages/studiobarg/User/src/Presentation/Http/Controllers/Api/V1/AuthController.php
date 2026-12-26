<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Studiobarg\User\Application\Commands\RegisterUserCommand;
use Studiobarg\User\Application\Handlers\CommandHandlers\RegisterUserHandler;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Services\PasswordHasherInterface;
use Studiobarg\User\Presentation\Http\Requests\Api\V1\LoginRequest;
use Studiobarg\User\Presentation\Http\Requests\Api\V1\RegisterRequest;
use Studiobarg\User\Presentation\Http\Resources\V1\UserResource;

/**
 * API Controller: Authentication (V1)
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly RegisterUserHandler $registerHandler,
        private readonly UserRepositoryInterface $userRepository,
        private readonly PasswordHasherInterface $passwordHasher
    ) {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        abort_unless((bool) config('user.registration_enabled', true), 403, 'Registration is disabled.');

        $command = new RegisterUserCommand(
            name: $request->validated('name'),
            email: $request->validated('email'),
            mobile: $request->validated('mobile'),
            username: $request->validated('username'),
            password: $request->validated('password')
        );

        $user = $this->registerHandler->handle($command);

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $user = Auth::user();
        $token = method_exists($user, 'createToken')
            ? $user->createToken('auth-token')->plainTextToken
            : null;

        return response()->json([
            'message' => 'Login successful',
            'user'    => new UserResource($user),
            'token'   => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && method_exists($user, 'currentAccessToken')) {
            $user->currentAccessToken()?->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name'     => ['sometimes', 'string', 'min:2', 'max:190'],
            'username' => ['sometimes', 'nullable', 'string', 'min:3', 'max:30', 'unique:users,username,' . $user->id],
            'bio'      => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        $user->fill($validated);
        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully',
            'user'    => new UserResource($user->fresh()),
        ]);
    }
}
