<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return ResponseHelper::error(
                'Email atau password salah.',
                Response::HTTP_UNAUTHORIZED,
            );
        }

        if ($user->status === 'banned') {
            return ResponseHelper::error(
                'Akun Anda telah dinonaktifkan.',
                Response::HTTP_FORBIDDEN,
            );
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return ResponseHelper::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user),
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        return ResponseHelper::success(
            UserResource::make($request->user()),
            'Data user berhasil diambil.',
        );
    }

    public function imageProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        return ResponseHelper::success([
            'photo_path' => $user->photo_path,
            'image_profile' => $user->photo_url,
        ], 'Foto profil berhasil diambil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return ResponseHelper::success(null, 'Logout berhasil.');
    }
}
