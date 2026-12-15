<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectCategoryRequest;
use App\Models\ProjectCategory;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ProjectCategoryController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    public function store(ProjectCategoryRequest $request): RedirectResponse
    {
        $user = $request->user();
        $name = (string) $request->validated('name');
        $slug = Str::slug($name) ?: Str::lower($name);

        $exists = ProjectCategory::availableFor($user)
            ->where(function ($q) use ($slug, $name) {
                $q->where('slug', $slug)
                    ->orWhereRaw('LOWER(name) = ?', [Str::lower($name)]);
            })
            ->exists();

        if ($exists) {
            return redirect()->back()->withErrors([
                'name' => 'This project category already exists.',
            ]);
        }

        $category = ProjectCategory::create([
            'name' => $name,
            'slug' => $slug,
            'is_global' => false,
            'user_id' => $user?->id,
        ]);

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Portfolio', "Added custom project category: {$category->name} ({$category->slug})");

        return redirect()->back()->with('success', "Custom category \"{$category->name}\" has been added.");
    }

    public function update(ProjectCategoryRequest $request, ProjectCategory $projectCategory): RedirectResponse
    {
        Gate::authorize('manage', $projectCategory);

        $user = $request->user();
        $name = (string) $request->validated('name');
        $newSlug = Str::slug($name) ?: Str::lower($name);
        $oldSlug = $projectCategory->slug;

        $exists = ProjectCategory::availableFor($user)
            ->where('id', '!=', $projectCategory->id)
            ->where(function ($q) use ($newSlug, $name) {
                $q->where('slug', $newSlug)
                    ->orWhereRaw('LOWER(name) = ?', [Str::lower($name)]);
            })
            ->exists();

        if ($exists) {
            return redirect()->back()->withErrors([
                'name' => 'This project category already exists.',
            ]);
        }

        $projectCategory->update([
            'name' => $name,
            'slug' => $newSlug,
        ]);

        if ($oldSlug !== $newSlug) {
            $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
            $portfolio->projects()->where('project_type', $oldSlug)->update(['project_type' => $newSlug]);
        }

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Portfolio', "Updated custom project category: {$projectCategory->name} ({$newSlug})");

        return redirect()->back()->with('success', "Custom category \"{$projectCategory->name}\" has been updated.");
    }

    public function destroy(Request $request, ProjectCategory $projectCategory): RedirectResponse
    {
        Gate::authorize('manage', $projectCategory);

        $name = $projectCategory->name;
        $slug = $projectCategory->slug;
        $projectCategory->delete();

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Portfolio', "Deleted custom project category: {$name} ({$slug})");

        return redirect()->back()->with('success', "Custom category \"{$name}\" has been deleted.");
    }
}
