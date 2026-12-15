<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PortfolioUser;
use App\Models\User;
use App\Models\UserSkill;

class UserSkillPolicy
{
    public function manage(User $user, UserSkill $skill, ?PortfolioUser $portfolio = null): bool
    {
        $ownerPortfolioId = $portfolio?->id ?? $user->portfolioUser()->value('id');

        return $ownerPortfolioId !== null
            && (int) $skill->portfolio_user_id === (int) $ownerPortfolioId;
    }
}
