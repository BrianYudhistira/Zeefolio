<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PortfolioUser;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function manage(User $user, Project $project, ?PortfolioUser $portfolio = null): bool
    {
        $ownerPortfolioId = $portfolio?->id ?? $user->portfolioUser()->value('id');

        return $ownerPortfolioId !== null
            && (int) $project->portfolio_user_id === (int) $ownerPortfolioId;
    }
}
