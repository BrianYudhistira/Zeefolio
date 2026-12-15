<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Http\Resources\Admin\RoleResource;
use App\Models\User;
use App\Services\LogService;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        protected RolePermissionService $rolePermissionService,
        protected LogService $logService,
    ) {}

    public function index(): Response
    {
        $this->rolePermissionService->ensureBootstrapped();

        $modelHasRolesTable = config('permission.table_names.model_has_roles', 'model_has_roles');
        $pivotRole = config('permission.column_names.role_pivot_key') ?: 'role_id';

        $userCountsByRoleId = DB::table($modelHasRolesTable)
            ->where('model_type', User::class)
            ->selectRaw("{$pivotRole} as role_id, COUNT(*) as aggregate")
            ->groupBy($pivotRole)
            ->pluck('aggregate', 'role_id');

        $roles = Role::with('permissions:id,name,group')
            ->where('guard_name', 'web')
            ->orderByRaw(RolePermissionService::rolePriorityOrderSql())
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => RoleResource::makeRole($role, (int) ($userCountsByRoleId[$role->id] ?? 0)));

        $permissions = Permission::with('roles:id,name')
            ->where('guard_name', 'web')
            ->orderBy('group')
            ->orderBy('name')
            ->get()
            ->map(function (Permission $perm) {
                $inferredGroup = $perm->group ?: Str::headline(explode('.', $perm->name)[0] ?? 'General');

                return [
                    'id' => $perm->id,
                    'name' => $perm->name,
                    'group' => $inferredGroup,
                    'description' => $perm->description,
                    'guard_name' => $perm->guard_name,
                    'roles' => $perm->roles->pluck('name')->values()->all(),
                    'roles_count' => $perm->roles->count(),
                    'created_at' => $perm->created_at,
                ];
            });

        $permissionGroups = $permissions
            ->pluck('group')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return Inertia::render('Admin/Roles/Index', [
            'roles' => $roles,
            'permissions' => $permissions,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $role = DB::transaction(function () use ($validated) {
            $created = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'web',
                'description' => $validated['description'] ?? null,
            ]);

            $created->syncPermissions($validated['permissions'] ?? []);

            return $created;
        });

        $this->rolePermissionService->clearCache();

        $assignedPermissions = $validated['permissions'] ?? [];
        $permSummary = $assignedPermissions !== [] ? implode(', ', $assignedPermissions) : 'none';

        $this->logService->adminLog(
            'Roles',
            "Created role \"{$role->name}\" with permissions: [{$permSummary}]"
        );

        return redirect()->back()->with('success', "Role \"{$role->name}\" has been created.");
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $isSystem = in_array($role->name, RolePermissionService::systemRoles(), true);
        $validated = $request->validated();

        $oldName = $role->name;
        $newName = $isSystem ? $role->name : $validated['name'];
        $oldPermissions = $role->permissions()->pluck('name')->values()->all();

        $newPermissions = DB::transaction(function () use ($role, $newName, $validated) {
            $role->update([
                'name' => $newName,
                'description' => $validated['description'] ?? $role->description,
            ]);

            if ($role->name === RolePermissionService::superAdminRole()) {
                $permissions = Permission::where('guard_name', 'web')->pluck('name')->values()->all();
            } else {
                $permissions = array_values($validated['permissions'] ?? []);
            }

            $role->syncPermissions($permissions);

            return $permissions;
        });

        $this->rolePermissionService->clearCache();

        $added = array_values(array_diff($newPermissions, $oldPermissions));
        $removed = array_values(array_diff($oldPermissions, $newPermissions));

        $changes = [];
        if (! $isSystem && $oldName !== $newName) {
            $changes[] = "renamed: {$oldName} -> {$newName}";
        }
        if ($added !== []) {
            $changes[] = '+added: ['.implode(', ', $added).']';
        }
        if ($removed !== []) {
            $changes[] = '-removed: ['.implode(', ', $removed).']';
        }
        $changeDetail = $changes !== [] ? implode(' | ', $changes) : 'no permission changes';

        $this->logService->adminLog(
            'Roles',
            "Updated role \"{$role->name}\" ({$changeDetail})"
        );

        return redirect()->back()->with('success', "Role \"{$role->name}\" has been updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, RolePermissionService::systemRoles(), true)) {
            abort(403, 'Core system roles (superadmin, member) cannot be deleted.');
        }

        $roleName = $role->name;

        $reassignedCount = DB::transaction(function () use ($role, $roleName): int {
            $affectedUsers = User::role($roleName, 'web')->get();
            foreach ($affectedUsers as $affectedUser) {
                $affectedUser->syncRoles([RolePermissionService::defaultRole()]);
            }

            $role->delete();

            return $affectedUsers->count();
        });

        $this->rolePermissionService->clearCache();

        $this->logService->adminLog(
            'Roles',
            "Deleted custom role \"{$roleName}\" (reassigned {$reassignedCount} user(s) to member)"
        );

        return redirect()->back()->with('success', "Role \"{$roleName}\" has been deleted.");
    }
}
