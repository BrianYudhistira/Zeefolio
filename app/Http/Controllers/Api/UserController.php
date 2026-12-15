<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->loadMissing('roles');

        return ResponseHelper::success(
            UserResource::make($user),
            'User data retrieved successfully.',
        );
    }
}
