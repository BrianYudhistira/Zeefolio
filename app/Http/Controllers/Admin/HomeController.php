<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHomeRequest;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    public function index(Request $request): Response
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $home = $portfolio->home()->first();

        return Inertia::render('Admin/Home/Index', [
            'home' => $home,
            'portfolioMeta' => [
                'slug' => $portfolio->slug,
                'is_active' => (bool) $portfolio->is_active,
                'theme' => $portfolio->theme,
            ],
        ]);
    }

    public function update(UpdateHomeRequest $request): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $oldSlug = $portfolio->slug;
        $validated = $request->validated();

        $portfolioUpdates = [];
        if (array_key_exists('is_active', $validated)) {
            $portfolioUpdates['is_active'] = (bool) $validated['is_active'];
        }
        if (! empty($validated['slug'])) {
            $portfolioUpdates['slug'] = $validated['slug'];
        }
        if ($portfolioUpdates !== []) {
            $portfolio->update($portfolioUpdates);
            $this->portfolioService->forgetSlugCache($oldSlug);
            $this->portfolioService->forgetSlugCache($portfolio->slug);
            $this->clearPortfolioCache($request);
        }

        $this->portfolioService->editHomeSection($request->user(), $validated);
        $this->logService->infoLog('Portfolio', "Updated home section (slug: {$portfolio->slug})");

        return redirect()->back()->with('success', 'Home section updated successfully.');
    }
}
