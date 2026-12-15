<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class SharedUserResource extends JsonResource
{
    /** @var array<int, string> */
    protected array $roleNames = [];

    /** @var array<int, string> */
    protected array $permissionNames = [];

    protected string $portfolioSlug = '';

    protected bool $portfolioIsActive = false;

    /**
     * Build the shared Inertia `auth.user` payload with resolved RBAC and portfolio metadata.
     *
     * @param  array<int, string>  $roleNames
     * @param  array<int, string>  $permissionNames
     */
    public static function fromSharedContext(
        User $user,
        array $roleNames,
        array $permissionNames,
        string $portfolioSlug,
        bool $portfolioIsActive,
    ): array {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $roleNames[0] ?? RolePermissionService::defaultRole(),
            'status' => $user->status,
            'bio' => $user->bio,
            'photo_path' => $user->photo_path,
            'photo_url' => $user->photo_url,
            'email_verified_at' => $user->email_verified_at,
            'last_login_at' => $user->last_login_at,
            'ip_address' => $user->ip_address,
            'location' => $user->location,
            'role_names' => $roleNames,
            'permission_names' => $permissionNames,
            'portfolio_slug' => $portfolioSlug,
            'portfolio_is_active' => $portfolioIsActive,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $roleNames = $this->roleNames !== []
            ? $this->roleNames
            : $this->roles->pluck('name')->values()->all();

        $permissionNames = $this->permissionNames !== []
            ? $this->permissionNames
            : $this->getAllPermissions()->pluck('name')->values()->all();

        return self::fromSharedContext(
            $this->resource,
            $roleNames,
            $permissionNames,
            $this->portfolioSlug !== '' ? $this->portfolioSlug : ($this->username ?: (string) config('portfolio.default_slug')),
            $this->portfolioIsActive,
        );
    }
}
