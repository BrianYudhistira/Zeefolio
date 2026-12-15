<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GlobalSkillCategoryRequest;
use App\Models\TechStackCategory;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GlobalSkillCategoryController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected LogService $logService,
        protected PortfolioService $portfolioService,
    ) {}

    public function store(GlobalSkillCategoryRequest $request): RedirectResponse
    {
        $category = TechStackCategory::create([
            'name' => $request->validated('name'),
            'user_id' => null,
            'is_global' => true,
        ]);

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Added skill category: {$category->name}");

        return redirect()->back()->with('success', "Skill category \"{$category->name}\" has been added.");
    }

    public function update(GlobalSkillCategoryRequest $request, TechStackCategory $category): RedirectResponse
    {
        abort_unless($category->is_global, 403, 'Only default categories can be modified here.');

        $category->update([
            'name' => $request->validated('name'),
        ]);

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Updated skill category: {$category->name}");

        return redirect()->back()->with('success', "Skill category \"{$category->name}\" has been updated.");
    }

    public function destroy(Request $request, TechStackCategory $category): RedirectResponse
    {
        abort_unless($category->is_global, 403, 'Only default categories can be deleted here.');

        $name = $category->name;
        $category->delete();

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Deleted skill category: {$name}");

        return redirect()->back()->with('success', "Skill category \"{$name}\" has been deleted.");
    }
}
