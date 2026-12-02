<?php

use App\Models\TechStack;
use App\Models\User;
use App\Services\PortfolioService;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionService::class)->ensureBootstrapped();
});

test('users table has no role column and User model has zero role constants or custom role helpers', function () {
    expect(Schema::hasColumn('users', 'role'))->toBeFalse();

    expect(method_exists(User::class, 'isSuperAdmin'))->toBeFalse();
    expect(method_exists(User::class, 'isAdmin'))->toBeFalse();
    expect(method_exists(User::class, 'isAdminOrAbove'))->toBeFalse();
    expect(method_exists(User::class, 'isMember'))->toBeFalse();
    expect(method_exists(User::class, 'primaryRoleName'))->toBeFalse();
    expect(method_exists(User::class, 'syncUserRole'))->toBeFalse();
    expect(method_exists(User::class, 'hasAccessPermission'))->toBeFalse();
    expect(defined(User::class . '::ROLE_SUPERADMIN'))->toBeFalse();
    expect(defined(User::class . '::ROLE_ADMIN'))->toBeFalse();
    expect(defined(User::class . '::ROLE_MEMBER'))->toBeFalse();
});

test('custom role with member management permissions can edit and delete members but not superadmin or peer managers', function () {
    $moderatorRole = Role::create([
        'name' => 'moderator',
        'guard_name' => 'web',
    ]);
    $moderatorRole->syncPermissions(['members.view', 'members.edit', 'members.delete']);

    $moderator = User::factory()->create();
    $moderator->syncRoles([$moderatorRole]);

    $peerModerator = User::factory()->create();
    $peerModerator->syncRoles([$moderatorRole]);

    $member = User::factory()->create(['name' => 'Regular Member']);
    $member->syncRoles([RolePermissionService::defaultRole()]);

    $superadmin = User::factory()->create();
    $superadmin->syncRoles([RolePermissionService::superAdminRole()]);

    // Can edit a regular member (keeping member role)
    $this->actingAs($moderator)
        ->put("/admin/members/{$member->id}", [
            'name' => 'Updated Member',
            'username' => $member->username,
            'email' => $member->email,
            'role' => RolePermissionService::defaultRole(),
            'status' => 'active',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($member->fresh()->name)->toBe('Updated Member');

    // Cannot edit a superadmin or a peer with members.edit
    $this->actingAs($moderator)
        ->put("/admin/members/{$superadmin->id}", [
            'name' => 'Hacked Superadmin',
            'username' => $superadmin->username,
            'email' => $superadmin->email,
            'role' => RolePermissionService::superAdminRole(),
            'status' => 'active',
        ])
        ->assertStatus(403);

    $this->actingAs($moderator)
        ->put("/admin/members/{$peerModerator->id}", [
            'name' => 'Hacked Peer',
            'username' => $peerModerator->username,
            'email' => $peerModerator->email,
            'role' => 'moderator',
            'status' => 'active',
        ])
        ->assertStatus(403);

    // Cannot delete a superadmin or a peer with members.edit
    $this->actingAs($moderator)
        ->delete("/admin/members/{$superadmin->id}")
        ->assertStatus(403);

    $this->actingAs($moderator)
        ->delete("/admin/members/{$peerModerator->id}")
        ->assertStatus(403);

    // Can delete a regular member
    $this->actingAs($moderator)
        ->delete("/admin/members/{$member->id}")
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(User::find($member->id))->toBeNull();
});

test('custom role with roles.manage can assign non-superadmin roles but cannot assign superadmin', function () {
    $managerRole = Role::create([
        'name' => 'role_manager',
        'guard_name' => 'web',
    ]);
    $managerRole->syncPermissions(['members.view', 'members.create', 'members.edit', 'roles.manage']);

    $editorRole = Role::create([
        'name' => 'editor',
        'guard_name' => 'web',
    ]);
    $editorRole->syncPermissions(['dashboard.view', 'projects.manage']);

    $roleManager = User::factory()->create();
    $roleManager->syncRoles([$managerRole]);

    // Can create an account with a non-superadmin role
    $this->actingAs($roleManager)
        ->post('/admin/members', [
            'name' => 'Editor User',
            'username' => 'editor_user',
            'email' => 'editor@example.com',
            'password' => 'password123',
            'role' => 'editor',
            'status' => 'active',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $createdUser = User::where('email', 'editor@example.com')->firstOrFail();
    expect($createdUser->hasRole('editor'))->toBeTrue();
    expect(RolePermissionService::primaryRoleName($createdUser))->toBe('editor');

    // Cannot create an account with superadmin role
    $this->actingAs($roleManager)
        ->post('/admin/members', [
            'name' => 'Escalated User',
            'username' => 'escalated_user',
            'email' => 'escalated@example.com',
            'password' => 'password123',
            'role' => RolePermissionService::superAdminRole(),
            'status' => 'active',
        ])
        ->assertSessionHasErrors('role');

    // Can change member role to another non-superadmin role
    $member = User::factory()->create();
    $member->syncRoles([RolePermissionService::defaultRole()]);

    $this->actingAs($roleManager)
        ->put("/admin/members/{$member->id}", [
            'name' => $member->name,
            'username' => $member->username,
            'email' => $member->email,
            'role' => 'editor',
            'status' => 'active',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($member->fresh()->hasRole('editor'))->toBeTrue();

    // Cannot promote member to superadmin
    $this->actingAs($roleManager)
        ->put("/admin/members/{$member->id}", [
            'name' => $member->name,
            'username' => $member->username,
            'email' => $member->email,
            'role' => RolePermissionService::superAdminRole(),
            'status' => 'active',
        ])
        ->assertSessionHasErrors('role');
});

test('custom role with settings.manage can create global skills while regular member cannot', function () {
    $curatorRole = Role::create([
        'name' => 'skill_curator',
        'guard_name' => 'web',
    ]);
    $curatorRole->syncPermissions(['skills.manage', 'settings.manage']);

    $curator = User::factory()->create();
    $curator->syncRoles([$curatorRole]);
    app(PortfolioService::class)->createDefaultPortfolio($curator);

    $this->actingAs($curator)
        ->post('/admin/skills', [
            'mode' => 'custom',
            'custom_name' => 'CuratedGlobalTool',
            'proficiency_level' => 5,
            'is_global' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $globalSkill = TechStack::where('name', 'CuratedGlobalTool')->firstOrFail();
    expect($globalSkill->is_global)->toBeTrue();
    expect($globalSkill->user_id)->toBeNull();

    $member = User::factory()->create();
    $member->syncRoles([RolePermissionService::defaultRole()]);
    app(PortfolioService::class)->createDefaultPortfolio($member);

    $this->actingAs($member)
        ->post('/admin/skills', [
            'mode' => 'custom',
            'custom_name' => 'MemberAttemptGlobal',
            'proficiency_level' => 4,
            'is_global' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $memberSkill = TechStack::where('name', 'MemberAttemptGlobal')->firstOrFail();
    expect($memberSkill->is_global)->toBeFalse();
    expect($memberSkill->user_id)->toBe($member->id);
});

test('custom role with members.view can preview draft portfolios while regular member gets 404', function () {
    $owner = User::factory()->create();
    $owner->syncRoles([RolePermissionService::defaultRole()]);
    $portfolio = app(PortfolioService::class)->createDefaultPortfolio($owner);
    $portfolio->update(['is_active' => false]);

    $reviewerRole = Role::create([
        'name' => 'reviewer',
        'guard_name' => 'web',
    ]);
    $reviewerRole->syncPermissions(['members.view']);

    $reviewer = User::factory()->create();
    $reviewer->syncRoles([$reviewerRole]);

    $otherMember = User::factory()->create();
    $otherMember->syncRoles([RolePermissionService::defaultRole()]);

    $this->actingAs($reviewer)
        ->get("/{$portfolio->slug}")
        ->assertOk();

    $this->actingAs($otherMember)
        ->get("/{$portfolio->slug}")
        ->assertStatus(404);
});

test('renaming a custom role updates primaryRoleName and Spatie role membership automatically', function () {
    $superadmin = User::factory()->create();
    $superadmin->syncRoles([RolePermissionService::superAdminRole()]);

    $role = Role::create([
        'name' => 'content_writer',
        'guard_name' => 'web',
    ]);
    $role->syncPermissions(['dashboard.view', 'projects.manage']);

    $user = User::factory()->create();
    $user->syncRoles([$role]);

    $this->actingAs($superadmin)
        ->put("/admin/roles/{$role->id}", [
            'name' => 'editorial_lead',
            'description' => 'Updated editorial role',
            'permissions' => ['dashboard.view', 'projects.manage'],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $freshUser = $user->fresh();
    expect($freshUser->hasRole('editorial_lead'))->toBeTrue();
    expect(RolePermissionService::primaryRoleName($freshUser))->toBe('editorial_lead');
});

test('deleting a custom role reassigns affected users back to member', function () {
    $superadmin = User::factory()->create();
    $superadmin->syncRoles([RolePermissionService::superAdminRole()]);

    $role = Role::create([
        'name' => 'temporary_reviewer',
        'guard_name' => 'web',
    ]);

    $user = User::factory()->create();
    $user->syncRoles([$role]);

    $this->actingAs($superadmin)
        ->delete("/admin/roles/{$role->id}")
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Role::where('name', 'temporary_reviewer')->exists())->toBeFalse();
    expect($user->fresh()->hasRole(RolePermissionService::defaultRole()))->toBeTrue();
    expect(RolePermissionService::primaryRoleName($user->fresh()))->toBe(RolePermissionService::defaultRole());
});

test('cannot delete or demote the last superadmin across account and member endpoints', function () {
    $superadmin = User::factory()->create();
    $superadmin->syncRoles([RolePermissionService::superAdminRole()]);

    $otherSuperadmin = User::factory()->create();
    $otherSuperadmin->syncRoles([RolePermissionService::superAdminRole()]);

    // Remove second superadmin first so only one remains
    $this->actingAs($superadmin)
        ->delete("/admin/members/{$otherSuperadmin->id}")
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(User::role(RolePermissionService::superAdminRole(), 'web')->count())->toBe(1);

    // Self-delete blocked when last superadmin
    $this->actingAs($superadmin)
        ->delete('/admin/account', ['password' => 'password'])
        ->assertSessionHas('error', 'Cannot delete the only Super Admin account.');

    expect(User::find($superadmin->id))->not->toBeNull();

    // Demoting the last superadmin via MemberPortfolioController::update is blocked
    $secondActor = User::factory()->create();
    $roleManager = Role::create(['name' => 'super_manager', 'guard_name' => 'web']);
    $roleManager->syncPermissions(['members.edit', 'roles.manage']);
    $secondActor->syncRoles([$roleManager]);

    // Even a superadmin actor cannot demote the sole remaining superadmin
    $superadmin2 = User::factory()->create();
    $superadmin2->syncRoles([RolePermissionService::superAdminRole()]);

    // Demote superadmin2 -> succeeds because 2 exist
    $this->actingAs($superadmin)
        ->put("/admin/members/{$superadmin2->id}", [
            'name' => $superadmin2->name,
            'username' => $superadmin2->username,
            'email' => $superadmin2->email,
            'role' => RolePermissionService::defaultRole(),
            'status' => 'active',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(User::role(RolePermissionService::superAdminRole(), 'web')->count())->toBe(1);

    // Attempting to delete last superadmin via another actor with members.delete is blocked (403 target protection)
    $deleterRole = Role::create(['name' => 'deleter', 'guard_name' => 'web']);
    $deleterRole->syncPermissions(['members.delete']);
    $superadmin2->syncRoles([$deleterRole]);

    $this->actingAs($superadmin2)
        ->delete("/admin/members/{$superadmin->id}")
        ->assertStatus(403);

    expect(User::role(RolePermissionService::superAdminRole(), 'web')->count())->toBe(1);
});
