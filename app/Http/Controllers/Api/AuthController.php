<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\AccountSuspendedException;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->authenticateForApi(
                (string) $request->validated('email'),
                (string) $request->validated('password'),
            );
        } catch (AccountSuspendedException) {
            return ResponseHelper::error(
                'Your account has been suspended.',
                Response::HTTP_FORBIDDEN,
            );
        } catch (AuthenticationException) {
            return ResponseHelper::error(
                'Invalid email or password.',
                Response::HTTP_UNAUTHORIZED,
            );
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return ResponseHelper::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user),
        ], 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->loadMissing('roles');

        return ResponseHelper::success(
            UserResource::make($user),
            'User profile retrieved successfully.',
        );
    }

    public function imageProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        return ResponseHelper::success([
            'photo_path' => $user->photo_path,
            'photo_url' => $user->photo_url,
            'image_profile' => $user->photo_url,
        ], 'Profile image retrieved successfully.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return ResponseHelper::success(null, 'Logged out successfully.');
    }
}
