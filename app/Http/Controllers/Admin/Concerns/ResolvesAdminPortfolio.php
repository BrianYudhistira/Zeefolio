<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\PortfolioUser;
use App\Services\PortfolioService;
use Illuminate\Http\Request;

trait ResolvesAdminPortfolio
{
    protected function resolvePortfolio(Request $request, PortfolioService $portfolioService): PortfolioUser
    {
        $user = $request->user();

        return $user->portfolioUser()->first() ?? $portfolioService->createDefaultPortfolio($user);
    }

    protected function clearPortfolioCache(Request $request, ?PortfolioService $portfolioService = null): void
    {
        $userId = $request->user()?->id;
        $service = $portfolioService ?? (property_exists($this, 'portfolioService') ? $this->portfolioService : null);

        if ($userId && $service instanceof PortfolioService) {
            $service->forgetUserPortfolioCache((int) $userId);
        }
    }

    protected function invalidateGlobalCatalog(Request $request, ?PortfolioService $portfolioService = null): void
    {
        $service = $portfolioService ?? (property_exists($this, 'portfolioService') ? $this->portfolioService : null);

        if ($service instanceof PortfolioService) {
            $service->bumpCatalogVersion();
        }

        $this->clearPortfolioCache($request, $service);
    }
}
