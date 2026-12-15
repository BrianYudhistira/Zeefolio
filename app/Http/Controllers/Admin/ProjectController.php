<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\TechStack;
use App\Services\LogService;
use App\Services\PortfolioService;
use App\Services\ProjectManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
        protected ProjectManagementService $projectManagementService,
    ) {}

    public function index(Request $request): Response
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);

        $projects = $portfolio->projects()
            ->with(['techStacks', 'images'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $techStacks = TechStack::with('category')
            ->availableFor($request->user())
            ->orderByDesc('is_global')
            ->orderBy('name')
            ->get();

        $projectCategories = ProjectCategory::availableFor($request->user())
            ->orderByDesc('is_global')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Projects/Index', [
            'projects' => $projects,
            'techStacks' => $techStacks,
            'projectCategories' => $projectCategories,
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $validated = $request->validated();

        $project = $this->projectManagementService->createProject(
            $portfolio,
            $request->user(),
            $validated,
            $request->file('image'),
            $this->extractShowcaseFiles($request, $validated),
        );

        $this->logService->infoLog('Portfolio', "Created project: {$project->title}");

        return redirect()->back()->with('success', "Project \"{$project->title}\" has been created.");
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        Gate::authorize('manage', [$project, $portfolio]);

        $validated = $request->validated();

        $project = $this->projectManagementService->updateProject(
            $portfolio,
            $request->user(),
            $project,
            $validated,
            $request->file('image'),
            $this->extractShowcaseFiles($request, $validated),
        );

        $this->logService->infoLog('Portfolio', "Updated project: {$project->title}");

        return redirect()->back()->with('success', "Project \"{$project->title}\" has been updated.");
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        Gate::authorize('manage', [$project, $portfolio]);

        $title = $this->projectManagementService->deleteProject($portfolio, $project);
        $this->logService->infoLog('Portfolio', "Deleted project: {$title}");

        return redirect()->back()->with('success', "Project \"{$title}\" has been deleted.");
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, array<int, \Illuminate\Http\UploadedFile>>
     */
    protected function extractShowcaseFiles(Request $request, array $validated): array
    {
        $files = [];
        foreach (array_keys($validated['showcases'] ?? []) as $index) {
            $uploaded = $request->file("showcases.{$index}.new_images", []);
            if (is_array($uploaded)) {
                $files[$index] = $uploaded;
            }
        }

        return $files;
    }
}
