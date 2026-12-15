<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Services\RolePermissionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Role;

/**
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    public static function makeRole(Role $role, int $usersCount): array
    {
        $isSystem = in_array($role->name, RolePermissionService::systemRoles(), true);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'description' => $role->description,
            'guard_name' => $role->guard_name,
            'is_system' => $isSystem,
            'users_count' => $usersCount,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
            'created_at' => $role->created_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return self::makeRole($this->resource, (int) ($this->users_count ?? 0));
    }
}
