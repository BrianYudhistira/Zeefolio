<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Services\RolePermissionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class StoreMemberRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('name')) {
            $updates['name'] = trim((string) $this->input('name'));
        }

        if ($this->has('username')) {
            $updates['username'] = Str::lower(trim((string) $this->input('username')));
        }

        if ($this->has('email')) {
            $updates['email'] = Str::lower(trim((string) $this->input('email')));
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(RolePermissionService $rolePermissionService): array
    {
        $rolePermissionService->ensureBootstrapped();
        $allowedRoles = self::assignableRolesFor($this->user());

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
            'status' => ['required', Rule::in(['active', 'dnd', 'banned'])],
            'bio' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function assignableRolesFor(?\App\Models\User $actor, ?\App\Models\User $target = null): array
    {
        $superAdminRole = RolePermissionService::superAdminRole();
        $defaultRole = RolePermissionService::defaultRole();

        $allRoles = Role::where('guard_name', 'web')->pluck('name')->all();
        $allRoles = $allRoles ?: [$superAdminRole, $defaultRole];

        if (! $actor) {
            return [$defaultRole];
        }

        if ($target && (int) $actor->id === (int) $target->id) {
            return [RolePermissionService::primaryRoleName($target)];
        }

        if (RolePermissionService::isSuperAdmin($actor)) {
            return $allRoles;
        }

        if ($actor->can('roles.manage')) {
            return array_values(array_filter(
                $allRoles,
                static fn (string $roleName): bool => $roleName !== $superAdminRole
            ));
        }

        return $target ? [RolePermissionService::primaryRoleName($target)] : [$defaultRole];
    }
}
