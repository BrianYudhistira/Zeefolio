<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PermissionRequest;
use App\Services\LogService;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function __construct(
        protected RolePermissionService $rolePermissionService,
        protected LogService $logService,
    ) {}

    public function store(PermissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $permName = $validated['name'];
        $groupName = trim((string) ($validated['group'] ?? '')) ?: Str::headline(explode('.', $permName)[0] ?? 'Custom');

        $roleNames = collect($validated['roles'] ?? [])
            ->push(RolePermissionService::superAdminRole())
            ->unique()
            ->values()
            ->all();

        $permission = DB::transaction(function () use ($permName, $groupName, $validated, $roleNames) {
            $created = Permission::create([
                'name' => $permName,
                'guard_name' => 'web',
                'group' => $groupName,
                'description' => $validated['description'] ?? null,
            ]);

            $roles = Role::whereIn('name', $roleNames)->where('guard_name', 'web')->get();
            $created->syncRoles($roles);

            return $created;
        });

        $this->rolePermissionService->clearCache();

        $this->logService->adminLog(
            'Permissions',
            "Created permission \"{$permission->name}\" in group \"{$groupName}\" (roles: [".implode(', ', $roleNames).'])'
        );

        return redirect()->back()->with('success', "Permission \"{$permission->name}\" has been created.");
    }

    public function update(PermissionRequest $request, Permission $permission): RedirectResponse
    {
        $validated = $request->validated();
        $systemPermissionNames = array_column(RolePermissionService::defaultPermissions(), 'name');
        $isSystemPermission = in_array($permission->name, $systemPermissionNames, true);

        $oldPermName = $permission->name;
        $oldRoles = $permission->roles()->pluck('name')->values()->all();

        $permName = $isSystemPermission ? $permission->name : $validated['name'];
        $groupName = trim((string) ($validated['group'] ?? '')) ?: Str::headline(explode('.', $permName)[0] ?? 'Custom');

        $roleDiffText = DB::transaction(function () use ($request, $permission, $permName, $groupName, $validated, $oldRoles): string {
            $permission->update([
                'name' => $permName,
                'group' => $groupName,
                'description' => $validated['description'] ?? null,
            ]);

            if (! $request->has('roles')) {
                return '';
            }

            $roleNames = collect($validated['roles'] ?? [])
                ->push(RolePermissionService::superAdminRole())
                ->unique()
                ->values()
                ->all();

            $roles = Role::whereIn('name', $roleNames)->where('guard_name', 'web')->get();
            $permission->syncRoles($roles);

            $addedRoles = array_values(array_diff($roleNames, $oldRoles));
            $removedRoles = array_values(array_diff($oldRoles, $roleNames));
            $parts = [];

            if ($addedRoles !== []) {
                $parts[] = '+roles: ['.implode(', ', $addedRoles).']';
            }
            if ($removedRoles !== []) {
                $parts[] = '-roles: ['.implode(', ', $removedRoles).']';
            }

            return $parts !== [] ? ' ('.implode(' | ', $parts).')' : '';
        });

        $this->rolePermissionService->clearCache();

        $renameNote = $oldPermName !== $permission->name ? " (renamed from \"{$oldPermName}\")" : '';
        $this->logService->adminLog(
            'Permissions',
            "Updated permission \"{$permission->name}\"{$renameNote}{$roleDiffText}"
        );

        return redirect()->back()->with('success', "Permission \"{$permission->name}\" has been updated.");
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        $systemPermissionNames = array_column(RolePermissionService::defaultPermissions(), 'name');
        if (in_array($permission->name, $systemPermissionNames, true)) {
            abort(403, 'Core system permissions cannot be deleted.');
        }

        $permName = $permission->name;
        $permission->delete();

        $this->rolePermissionService->clearCache();
        $this->logService->adminLog('Permissions', "Deleted permission \"{$permName}\"");

        return redirect()->back()->with('success', "Permission \"{$permName}\" has been deleted.");
    }
}
