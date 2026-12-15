<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Services\RolePermissionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        /** @var Permission|null $permission */
        $permission = $this->route('permission');
        $systemNames = array_column(RolePermissionService::defaultPermissions(), 'name');
        $isSystem = $permission && in_array($permission->name, $systemNames, true);

        if ($isSystem && $permission) {
            $this->merge(['name' => $permission->name]);
        } elseif ($this->has('name')) {
            $this->merge(['name' => Str::lower(trim((string) $this->input('name')))]);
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

        /** @var Permission|null $permission */
        $permission = $this->route('permission');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('permissions', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($permission?->id),
            ],
            'group' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ];
    }
}
