<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RolePermissionService;

class UserPolicy
{
    /**
     * Determine whether the actor can edit the target member account (self allowed).
     */
    public function manageMember(User $actor, User $target): bool
    {
        return $this->canManageTargetAccount($actor, $target, true);
    }

    /**
     * Determine whether the actor can delete the target member account (self blocked).
     */
    public function deleteMember(User $actor, User $target): bool
    {
        if ((int) $actor->id === (int) $target->id) {
            return false;
        }

        return $this->canManageTargetAccount($actor, $target, false);
    }

    protected function canManageTargetAccount(User $actor, User $target, bool $allowSelf): bool
    {
        if (RolePermissionService::isSuperAdmin($actor)) {
            return true;
        }

        if ($allowSelf && (int) $actor->id === (int) $target->id) {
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
}
