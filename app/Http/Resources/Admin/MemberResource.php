<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\TechStack;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin User
 */
class MemberResource extends JsonResource
{
    /** @var Collection<int, TechStack> */
    protected Collection $customSkills;

    protected bool $canEdit = false;

    protected bool $canChangeRole = false;

    protected bool $canDelete = false;

    /**
     * @param  Collection<int, TechStack>  $customSkills
     */
    public static function makeMember(
        User $member,
        Collection $customSkills,
        bool $canEdit,
        bool $canChangeRole,
        bool $canDelete,
    ): array {
        $portfolio = $member->portfolioUser;
        $primaryRole = RolePermissionService::primaryRoleName($member);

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
            'can_edit' => $canEdit,
            'can_change_role' => $canChangeRole,
            'can_delete' => $canDelete,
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
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return self::makeMember(
            $this->resource,
            $this->customSkills ?? collect(),
            $this->canEdit,
            $this->canChangeRole,
            $this->canDelete,
        );
    }
}
