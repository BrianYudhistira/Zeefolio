<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Services\RolePermissionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        /** @var Role|null $role */
        $role = $this->route('role');
        $isSystem = $role && in_array($role->name, RolePermissionService::systemRoles(), true);

        if ($isSystem && $role) {
            $this->merge(['name' => $role->name]);

            return;
        }

        if ($this->has('name')) {
            $rawName = trim((string) $this->input('name'));
            $normalized = Str::slug($rawName, '_') ?: Str::lower($rawName);
            $this->merge(['name' => $normalized]);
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

        /** @var Role|null $role */
        $role = $this->route('role');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Role ":input" already exists.',
        ];
    }
}
