<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Resources\Admin\SharedUserResource;
use App\Models\User;
use App\Services\PortfolioService;
use App\Services\RolePermissionService;
use App\Services\UserNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log as LaravelLog;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        protected RolePermissionService $rolePermissionService,
        protected PortfolioService $portfolioService,
        protected UserNotificationService $userNotificationService,
    ) {}

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $sharedUser = $user ? $this->buildSharedUser($user) : null;
        $isAdminRoute = $request->is('admin', 'admin/*');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $sharedUser,
            ],
            'flash' => [
                'id' => fn () => uniqid('flash_', true),
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'notifications' => fn () => ($user && $isAdminRoute)
                ? $this->safeFetchNotifications($user)
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSharedUser(User $user): array
    {
        try {
            $this->rolePermissionService->ensureBootstrapped();
        } catch (\Throwable $e) {
            LaravelLog::warning('RBAC bootstrap check failed while sharing Inertia props.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);
        }

        try {
            $user->loadMissing('roles.permissions', 'permissions');

            if ($user->roles->isEmpty()) {
                $user->assignRole(RolePermissionService::defaultRole());
                $user->load('roles.permissions');
            }

            $roleNames = $user->roles->pluck('name')->values()->all();
            $permissionNames = $user->getAllPermissions()->pluck('name')->values()->all();
        } catch (\Throwable $e) {
            LaravelLog::warning('Failed to resolve user roles/permissions for Inertia props.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);
            $roleNames = [RolePermissionService::defaultRole()];
            $permissionNames = [];
        }

        try {
            $portfolioMeta = $this->portfolioService->getUserPortfolioMeta($user);
            $portfolioSlug = $portfolioMeta['slug'];
            $portfolioIsActive = (bool) $portfolioMeta['is_active'];
        } catch (\Throwable $e) {
            LaravelLog::warning('Failed to resolve portfolio meta for Inertia props.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);
            $portfolioSlug = $user->username ?: (string) config('portfolio.default_slug');
            $portfolioIsActive = false;
        }

        return SharedUserResource::fromSharedContext(
            $user,
            $roleNames,
            $permissionNames,
            $portfolioSlug,
            $portfolioIsActive,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function safeFetchNotifications(User $user): array
    {
        try {
            return $this->userNotificationService->fetchPopupNotifications($user);
        } catch (\Throwable $e) {
            LaravelLog::warning('Failed to fetch shared popup notifications.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
