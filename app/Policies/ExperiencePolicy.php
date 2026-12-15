<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Experience;
use App\Models\PortfolioUser;
use App\Models\User;

class ExperiencePolicy
{
    public function manage(User $user, Experience $experience, ?PortfolioUser $portfolio = null): bool
    {
        $ownerPortfolioId = $portfolio?->id ?? $user->portfolioUser()->value('id');

        return $ownerPortfolioId !== null
            && (int) $experience->portfolio_user_id === (int) $ownerPortfolioId;
    }
}
