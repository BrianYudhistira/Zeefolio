<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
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

        /** @var User|null $member */
        $member = $this->route('member');
        $allowedRoles = StoreMemberRequest::assignableRolesFor($this->user(), $member);

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($member?->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($member?->id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
            'status' => ['required', Rule::in(['active', 'dnd', 'banned'])],
            'bio' => ['nullable', 'string', 'max:500'],
        ];
    }
}
