<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GlobalProjectCategoryRequest;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GlobalProjectCategoryController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected LogService $logService,
        protected PortfolioService $portfolioService,
    ) {}

    public function store(GlobalProjectCategoryRequest $request): RedirectResponse
    {
        $name = (string) $request->validated('name');
        $slug = Str::slug($name) ?: Str::lower($name);

        $category = ProjectCategory::create([
            'name' => $name,
            'slug' => $slug,
            'is_global' => true,
            'user_id' => null,
        ]);

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Added default project category: {$category->name} ({$category->slug})");

        return redirect()->back()->with('success', "Default project category \"{$category->name}\" has been added.");
    }

    public function update(GlobalProjectCategoryRequest $request, ProjectCategory $projectCategory): RedirectResponse
    {
        if (! $projectCategory->is_global) {
            abort(403, 'Only default project categories can be edited here.');
        }

        $oldSlug = $projectCategory->slug;
        $name = (string) $request->validated('name');
        $newSlug = Str::slug($name) ?: Str::lower($name);

        $projectCategory->update([
            'name' => $name,
            'slug' => $newSlug,
        ]);

        if ($oldSlug !== $newSlug) {
            Project::where('project_type', $oldSlug)->update(['project_type' => $newSlug]);
        }

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Updated default project category: {$projectCategory->name} ({$newSlug})");

        return redirect()->back()->with('success', "Default project category \"{$projectCategory->name}\" has been updated.");
    }

    public function destroy(Request $request, ProjectCategory $projectCategory): RedirectResponse
    {
        if (! $projectCategory->is_global) {
            abort(403, 'Only default project categories can be deleted here.');
        }

        $name = $projectCategory->name;
        $slug = $projectCategory->slug;
        $projectCategory->delete();

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Deleted default project category: {$name} ({$slug})");

        return redirect()->back()->with('success', "Default project category \"{$name}\" has been deleted.");
    }
}
