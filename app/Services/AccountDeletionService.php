<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountDeletionService
{
    public function __construct(
        protected PortfolioService $portfolioService,
    ) {}

    /**
     * Determine whether deleting or demoting this user would leave zero Super Admins.
     */
    public function isLastSuperAdmin(User $user): bool
    {
        return RolePermissionService::isSuperAdmin($user)
            && User::role(RolePermissionService::superAdminRole(), 'web')->count() <= 1;
    }

    /**
     * Revoke remember tokens, web sessions, and all Sanctum personal access tokens.
     */
    public function revokeSessionsAndTokens(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
    }

    /**
     * Permanently delete a user account, its portfolio SQL records, sessions/tokens, and local files.
     */
    public function deleteAccount(User $user): void
    {
        $userId = (int) $user->id;
        $oldPhotoToDelete = ($user->photo_path && ! str_starts_with($user->photo_path, 'http'))
            ? $user->photo_path
            : null;

        $portfolio = $user->portfolioUser()->with(['home', 'projects.images'])->first();
        $portfolioFilesToDelete = $portfolio
            ? $this->portfolioService->collectPortfolioFilePaths($portfolio)
            : [];

        DB::transaction(function () use ($user, $portfolio, $userId) {
            if ($portfolio) {
                $this->portfolioService->deletePortfolioRecordOnly($portfolio);
            }

            DB::table('sessions')->where('user_id', $userId)->delete();
            $user->tokens()->delete();
            $user->delete();
        });

        $disk = Storage::disk('public');
        if ($oldPhotoToDelete) {
            $disk->delete($oldPhotoToDelete);
        }

        foreach ($portfolioFilesToDelete as $filePath) {
            $disk->delete($filePath);
        }

        $this->portfolioService->forgetUserPortfolioCache($userId);
    }
}
