<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TechStack;
use App\Models\TechStackCategory;
use App\Models\User;
use App\Services\LogService;
use App\Services\PortfolioService;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class MemberPortfolioController extends Controller
{
    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
        protected RolePermissionService $rolePermissionService,
    ) {}

    public function index(Request $request): Response
    {
        $this->rolePermissionService->ensureBootstrapped();

        $actor = $request->user();
        $actor->loadMissing('roles.permissions', 'permissions');

        $rolePriority = static function (User $user): int {
            return match (RolePermissionService::primaryRoleName($user)) {
                RolePermissionService::superAdminRole() => 1,
                'admin' => 2,
                RolePermissionService::defaultRole() => 4,
                default => 3,
            };
        };

        $users = User::with([
            'roles.permissions:id,name',
            'permissions:id,name',
            'portfolioUser.home',
            'portfolioUser.contacts',
            'portfolioUser.projects.techStacks',
            'portfolioUser.experiences',
            'portfolioUser.userSkills.techStack.category',
        ])
            ->orderByDesc('created_at')
            ->get()
            ->sort(function (User $a, User $b) use ($rolePriority): int {
                $priorityDiff = $rolePriority($a) <=> $rolePriority($b);
                if ($priorityDiff !== 0) {
                    return $priorityDiff;
                }

                return ($b->created_at?->getTimestamp() ?? 0) <=> ($a->created_at?->getTimestamp() ?? 0);
            })
            ->values();

        $customTechStacksByUser = TechStack::with('category')
            ->whereNotNull('user_id')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('user_id');

        $actorCanEditMembers = $actor->can('members.edit');
        $actorCanDeleteMembers = $actor->can('members.delete');
        $actorCanAssignRoles = RolePermissionService::isSuperAdmin($actor) || $actor->can('roles.manage');

        $members = $users->map(function (User $member) use ($customTechStacksByUser, $actor, $actorCanEditMembers, $actorCanDeleteMembers, $actorCanAssignRoles) {
            $portfolio = $member->portfolioUser;
            $customSkills = ($customTechStacksByUser->get($member->id) ?? collect())->values();
            $primaryRole = RolePermissionService::primaryRoleName($member);

            $canEditAccount = $actorCanEditMembers && $this->canManageTargetAccount($actor, $member, allowSelf: true);

            $canChangeRole = $actorCanEditMembers
                && $actorCanAssignRoles
                && $actor->id !== $member->id
                && $this->canManageTargetAccount($actor, $member);

            $canDeleteAccount = $actorCanDeleteMembers
                && $actor->id !== $member->id
                && $this->canManageTargetAccount($actor, $member);

            return [
                'id' => $member->id,
                'name' => $member->name,
                'username' => $member->username,
                'email' => $member->email,
                'role' => $primaryRole,
                'roles' => $member->roles->pluck('name')->values()->all(),
                'status' => $member->status ?? 'active',
                'bio' => $member->bio,
                'photo_url' => $member->photo_url,
                'last_login_at' => $member->last_login_at,
                'ip_address' => $member->ip_address,
                'location' => $member->location,
                'created_at' => $member->created_at,
                'can_edit' => $canEditAccount,
                'can_change_role' => $canChangeRole,
                'can_delete' => $canDeleteAccount,
                'has_portfolio' => (bool) $portfolio,
                'portfolio' => $portfolio ? [
                    'id' => $portfolio->id,
                    'slug' => $portfolio->slug,
                    'theme' => $portfolio->theme,
                    'is_active' => (bool) $portfolio->is_active,
                    'home' => $portfolio->home,
                    'contacts' => $portfolio->contacts,
                    'projects' => $portfolio->projects->map(fn ($p) => [
                        'id' => $p->id,
                        'title' => $p->title,
                        'slug' => $p->slug,
                        'project_type' => $p->project_type,
                        'description' => $p->description,
                        'is_featured' => (bool) $p->is_featured,
                        'tech_stacks' => $p->techStacks->pluck('name')->values(),
                    ])->values(),
                    'experiences' => $portfolio->experiences->values(),
                    'skills' => $portfolio->userSkills->map(fn ($us) => [
                        'id' => $us->id,
                        'proficiency_level' => $us->proficiency_level,
                        'tech_stack' => $us->techStack ? [
                            'id' => $us->techStack->id,
                            'name' => $us->techStack->name,
                            'icon' => $us->techStack->icon,
                            'is_global' => (bool) $us->techStack->is_global,
                            'category' => $us->techStack->category?->name,
                        ] : null,
                    ])->filter(fn ($us) => $us['tech_stack'] !== null)->values(),
                ] : null,
                'custom_skills' => $customSkills->map(fn (TechStack $ts) => [
                    'id' => $ts->id,
                    'name' => $ts->name,
                    'icon' => $ts->icon,
                    'is_global' => (bool) $ts->is_global,
                    'category' => $ts->category?->name,
                    'created_at' => $ts->created_at,
                ]),
            ];
        });

        $availableRoles = Role::where('guard_name', 'web')
            ->orderByRaw("CASE name WHEN 'superadmin' THEN 1 WHEN 'admin' THEN 2 WHEN 'member' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return Inertia::render('Admin/Members/Index', [
            'members' => $members,
            'currentUserRole' => RolePermissionService::primaryRoleName($actor),
            'canAssignRoles' => $actorCanAssignRoles,
            'assignableRoles' => $this->assignableRoleNamesForActor($actor),
            'availableRoles' => $availableRoles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->rolePermissionService->ensureBootstrapped();
        $actor = $request->user();

        $allowedRoles = $this->assignableRoleNamesForActor($actor);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
            'status' => ['required', Rule::in(['active', 'dnd', 'banned'])],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $member = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => trim($validated['name']),
                'username' => trim($validated['username']),
                'email' => trim($validated['email']),
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'],
                'bio' => $validated['bio'] ?? null,
            ]);

            $user->syncRoles([$validated['role']]);
            $this->portfolioService->createDefaultPortfolio($user);

            return $user;
        });

        $assignedRole = $validated['role'];
        $this->logService->adminLog('Users', "Created account @{$member->username} with role {$assignedRole}");

        return redirect()->back()->with('success', "Account \"{$member->name}\" ({$assignedRole}) has been created.");
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $this->rolePermissionService->ensureBootstrapped();
        $actor = $request->user();
        $member->loadMissing('roles.permissions', 'permissions');

        if (! $this->canManageTargetAccount($actor, $member, allowSelf: true)) {
            abort(403, 'You do not have permission to modify this account.');
        }

        $allowedRoles = $this->assignableRoleNamesForActor($actor, $member);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($member->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
            'status' => ['required', Rule::in(['active', 'dnd', 'banned'])],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        if ($actor->id === $member->id && $validated['status'] === 'banned') {
            return redirect()->back()->withErrors([
                'status' => 'You cannot suspend your own active account.',
            ]);
        }

        $oldRole = RolePermissionService::primaryRoleName($member);
        $newRole = $validated['role'];
        $oldStatus = $member->status ?? 'active';
        $superAdminRole = RolePermissionService::superAdminRole();

        if ($oldRole === $superAdminRole && $newRole !== $superAdminRole && User::role($superAdminRole, 'web')->count() <= 1) {
            return redirect()->back()->withErrors([
                'role' => 'Cannot demote the last Super Admin account.',
            ]);
        }

        $updatePayload = [
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => trim($validated['email']),
            'status' => $validated['status'],
            'bio' => $validated['bio'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updatePayload['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($member, $updatePayload, $validated, $newRole) {
            $member->update($updatePayload);
            $member->syncRoles([$newRole]);

            if ($validated['status'] === 'banned') {
                $member->forceFill(['remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $member->id)->delete();
            }
        });

        if ($oldRole !== $newRole) {
            $this->rolePermissionService->clearCache();
        }

        $this->portfolioService->forgetUserPortfolioCache($member->id);

        if ($oldStatus !== $member->status) {
            if ($member->status === 'banned') {
                $this->logService->adminLog(
                    'Security',
                    "BANNED account @{$member->username} (ID: {$member->id}) from '{$oldStatus}' to 'banned' by @{$actor->username}"
                );
            } elseif ($oldStatus === 'banned') {
                $this->logService->adminLog(
                    'Security',
                    "UNBANNED account @{$member->username} (ID: {$member->id}) from 'banned' to '{$member->status}' by @{$actor->username}"
                );
            }
        }

        if ($oldRole !== $newRole) {
            $this->logService->adminLog(
                'Security',
                "Changed role for @{$member->username} (ID: {$member->id}) from '{$oldRole}' to '{$newRole}' by @{$actor->username}"
            );
        }

        $this->logService->adminLog(
            'Users',
            "Updated account @{$member->username} (role: {$newRole}, status: {$member->status})"
        );

        return redirect()->back()->with('success', "Account \"{$member->name}\" has been updated.");
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        $actor = $request->user();
        $member->loadMissing('roles.permissions', 'permissions');

        if ($actor->id === $member->id) {
            abort(403, 'You cannot delete your own account.');
        }

        if (! $this->canManageTargetAccount($actor, $member)) {
            abort(403, 'You do not have permission to delete this account.');
        }

        if (RolePermissionService::isSuperAdmin($member) && User::role(RolePermissionService::superAdminRole(), 'web')->count() <= 1) {
            abort(422, 'Cannot delete the last Super Admin account.');
        }

        $name = $member->name;
        $username = $member->username;
        $oldPhotoToDelete = ($member->photo_path && ! str_starts_with($member->photo_path, 'http'))
            ? $member->photo_path
            : null;

        $portfolio = $member->portfolioUser()->with(['home', 'projects.images'])->first();
        $portfolioFilesToDelete = $portfolio
            ? $this->portfolioService->collectPortfolioFilePaths($portfolio)
            : [];

        DB::beginTransaction();

        try {
            if ($portfolio) {
                $this->portfolioService->deletePortfolioRecordOnly($portfolio);
            }

            DB::table('sessions')->where('user_id', $member->id)->delete();
            $member->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $disk = Storage::disk('public');
        if ($oldPhotoToDelete) {
            $disk->delete($oldPhotoToDelete);
        }
        foreach ($portfolioFilesToDelete as $filePath) {
            $disk->delete($filePath);
        }

        $this->portfolioService->forgetUserPortfolioCache($member->id);

        $this->logService->adminLog(
            'Security',
            "Deleted account @{$username} by @{$actor->username}"
        );

        return redirect()->back()->with('success', "Account \"{$name}\" has been deleted.");
    }

    public function preview(Request $request, User $member): RedirectResponse
    {
        $portfolio = $this->portfolioService->getPublicPortfolio($member->id);

        if (! $portfolio) {
            abort(404, 'This member has not initialized their portfolio yet.');
        }

        return redirect()->route('portfolio.index', ['slug' => $portfolio->slug]);
    }

    public function promoteSkill(Request $request, TechStack $techStack): RedirectResponse
    {
        $originalUserId = $techStack->user_id;
        $techStack->load('category');

        DB::transaction(function () use ($techStack): void {
            $category = $techStack->category;
            $nextCategoryId = $techStack->category_id;

            if ($category && ! $category->is_global) {
                $existingGlobalCategory = TechStackCategory::global()
                    ->whereRaw('LOWER(name) = ?', [Str::lower($category->name)])
                    ->first();

                if ($existingGlobalCategory) {
                    $nextCategoryId = $existingGlobalCategory->id;
                } else {
                    $category->update([
                        'is_global' => true,
                        'user_id' => null,
                    ]);
                }
            }

            $techStack->update([
                'is_global' => true,
                'user_id' => null,
                'category_id' => $nextCategoryId,
            ]);
        });

        if ($originalUserId) {
            $this->portfolioService->forgetUserPortfolioCache((int) $originalUserId);
        }
        $this->portfolioService->bumpCatalogVersion();

        $this->logService->adminLog(
            'Portfolio',
            "Promoted custom skill '{$techStack->name}' to default",
            array_filter([
                'notify_user_id' => $originalUserId ? (int) $originalUserId : null,
                'action_url' => '/admin/skills',
            ])
        );

        return redirect()->back()->with('success', "Skill \"{$techStack->name}\" promoted to Default.");
    }

    /**
     * Determine whether the actor can edit or delete the target account.
     */
    protected function canManageTargetAccount(User $actor, User $target, bool $allowSelf = false): bool
    {
        if (RolePermissionService::isSuperAdmin($actor)) {
            return true;
        }

        if ($allowSelf && $actor->id === $target->id) {
            return true;
        }

        if (RolePermissionService::isSuperAdmin($target)) {
            return false;
        }

        if ($actor->can('roles.manage')) {
            return true;
        }

        return ! $target->can('roles.manage') && ! $target->can('members.edit');
    }

    /**
     * Determine which Spatie role names the actor may assign when creating or updating an account.
     *
     * @return array<int, string>
     */
    protected function assignableRoleNamesForActor(User $actor, ?User $target = null): array
    {
        $superAdminRole = RolePermissionService::superAdminRole();
        $defaultRole = RolePermissionService::defaultRole();

        $allRoles = Role::where('guard_name', 'web')->pluck('name')->all();
        $allRoles = $allRoles ?: [$superAdminRole, $defaultRole];

        if ($target && $actor->id === $target->id) {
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
