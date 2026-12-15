<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProjectCategory;
use App\Models\User;

class ProjectCategoryPolicy
{
    public function manage(User $user, ProjectCategory $category): bool
    {
        return ! $category->is_global && (int) $category->user_id === (int) $user->id;
    }
}
