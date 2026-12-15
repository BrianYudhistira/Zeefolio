<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TechStackCategory;
use App\Models\User;

class TechStackCategoryPolicy
{
    public function manageCustom(User $user, TechStackCategory $category): bool
    {
        return ! $category->is_global && (int) $category->user_id === (int) $user->id;
    }
}
