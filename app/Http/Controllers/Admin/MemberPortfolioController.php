<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMemberRequest;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Http\Resources\Admin\MemberResource;
use App\Models\TechStack;
use App\Models\TechStackCategory;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\LogService;
use App\Services\PortfolioService;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class MemberPortfolioController extends Controller
{
    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
        protected RolePermissionService $rolePermissionService,
        protected AccountDeletionService $accountDeletionService,
    ) {}

    public function index(Request $request): Response
    {
        $this->rolePermissionService->ensureBootstrapped();

        $actor = $request->user();
        $actor->loadMissing('roles.permissions', 'permissions');

        $rolePriority = static fn (User $user): int => match (RolePermissionService::primaryRoleName($user)) {
            RolePermissionService::superAdminRole() => 1,
            'admin' => 2,
            RolePermissionService::defaultRole() => 4,
            default => 3,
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

                return $priorityDiff !== 0
                    ? $priorityDiff
                    : ($b->created_at?->getTimestamp() ?? 0) <=> ($a->created_at?->getTimestamp() ?? 0);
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

        $members = $users->map(function (User $member) use (
            $customTechStacksByUser,
            $actor,
            $actorCanEditMembers,
            $actorCanDeleteMembers,
            $actorCanAssignRoles,
        ) {
            $canEditAccount = $actorCanEditMembers && Gate::forUser($actor)->allows('manageMember', $member);
            $canChangeRole = $actorCanEditMembers
                && $actorCanAssignRoles
                && (int) $actor->id !== (int) $member->id
                && Gate::forUser($actor)->allows('deleteMember', $member);
            $canDeleteAccount = $actorCanDeleteMembers
                && Gate::forUser($actor)->allows('deleteMember', $member);

            return MemberResource::makeMember(
                $member,
                ($customTechStacksByUser->get($member->id) ?? collect())->values(),
                $canEditAccount,
                $canChangeRole,
                $canDeleteAccount,
            );
        });

        $availableRoles = Role::where('guard_name', 'web')
            ->orderByRaw(RolePermissionService::rolePriorityOrderSql())
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return Inertia::render('Admin/Members/Index', [
            'members' => $members,
            'currentUserRole' => RolePermissionService::primaryRoleName($actor),
            'canAssignRoles' => $actorCanAssignRoles,
            'assignableRoles' => StoreMemberRequest::assignableRolesFor($actor),
            'availableRoles' => $availableRoles,
        ]);
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $member = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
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

    public function update(UpdateMemberRequest $request, User $member): RedirectResponse
    {
        $actor = $request->user();
        $member->loadMissing('roles.permissions', 'permissions');

        Gate::authorize('manageMember', $member);

        $validated = $request->validated();

        if ((int) $actor->id === (int) $member->id && $validated['status'] === 'banned') {
            return redirect()->back()->withErrors([
                'status' => 'You cannot suspend your own active account.',
            ]);
        }

        $oldRole = RolePermissionService::primaryRoleName($member);
        $newRole = $validated['role'];
        $oldStatus = $member->status ?? 'active';
        $superAdminRole = RolePermissionService::superAdminRole();

        if ($oldRole === $superAdminRole && $newRole !== $superAdminRole && $this->accountDeletionService->isLastSuperAdmin($member)) {
            return redirect()->back()->withErrors([
                'role' => 'Cannot demote the last Super Admin account.',
            ]);
        }

        $updatePayload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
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
                $this->accountDeletionService->revokeSessionsAndTokens($member);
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

        Gate::authorize('deleteMember', $member);

        if ($this->accountDeletionService->isLastSuperAdmin($member)) {
            return redirect()->back()->with('error', 'Cannot delete the only Super Admin account.');
        }

        $name = $member->name;
        $username = $member->username;

        $this->accountDeletionService->deleteAccount($member);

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
}
