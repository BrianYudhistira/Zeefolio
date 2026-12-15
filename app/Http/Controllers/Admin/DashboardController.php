<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Log;
use App\Services\PortfolioAnalyticsService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected PortfolioService $portfolioService,
        protected PortfolioAnalyticsService $analyticsService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $portfolio = $this->portfolioService->getPortfolio($user);

        $projects = $portfolio?->projects ?? collect();
        $skills = $portfolio?->userSkills ?? collect();
        $experiences = $portfolio?->experiences ?? collect();

        $range = $this->analyticsService->normalizeRange((string) $request->query('range', '24h'));
        $viewAnalytics = $this->analyticsService->buildViewAnalytics($portfolio?->id, $range);

        $recentLogs = Log::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(6)
            ->get(['id', 'type', 'module', 'message', 'ip_address', 'location', 'created_at']);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'projects' => $projects->count(),
                'featuredProjects' => $projects->where('is_featured', true)->count(),
                'skills' => $skills->count(),
                'experiences' => $experiences->count(),
                'logs' => Log::query()->where('user_id', $user->id)->count(),
                'views' => $viewAnalytics['totalViews'],
            ],
            'viewAnalytics' => $viewAnalytics,
            'portfolioSummary' => [
                'is_active' => (bool) ($portfolio?->is_active ?? false),
                'slug' => $portfolio?->slug,
                'theme' => $portfolio?->theme ?? 'default',
                'home_name' => $portfolio?->home?->name,
                'contact_email' => $portfolio?->contacts?->email,
            ],
            'recentProjects' => $projects->sortBy('sort_order')->take(5)->values()->map(fn ($project) => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'project_type' => $project->project_type,
                'is_featured' => (bool) $project->is_featured,
                'tech_stacks' => $project->techStacks->pluck('name')->values(),
            ]),
            'recentLogs' => $recentLogs,
        ]);
    }
}
