<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillCategoryRequest;
use App\Http\Requests\Admin\UpdateSkillDisplayCategoriesRequest;
use App\Models\TechStackCategory;
use App\Models\User;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SkillCategoryController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    public function updateDisplayCategories(UpdateSkillDisplayCategoriesRequest $request): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $categoryIds = array_values(array_map('intval', $request->validated('skill_categories')));

        $portfolio->update([
            'skill_categories' => $categoryIds,
        ]);

        $categoryNames = TechStackCategory::whereIn('id', $categoryIds)->pluck('name')->implode(', ');
        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Updated portfolio skill display categories: {$categoryNames}");

        return redirect()->back()->with('success', 'Portfolio skill categories updated successfully.');
    }

    public function store(SkillCategoryRequest $request): RedirectResponse
    {
        $user = $request->user();
        $name = (string) $request->validated('name');
        $this->assertUniqueCategoryName($user, $name);

        $category = TechStackCategory::create([
            'name' => $name,
            'user_id' => $user->id,
            'is_global' => false,
        ]);

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Added custom skill category: {$category->name}");

        return redirect()->back()->with('success', "Custom category \"{$category->name}\" has been added.");
    }

    public function update(SkillCategoryRequest $request, TechStackCategory $category): RedirectResponse
    {
        Gate::authorize('manageCustom', $category);

        $user = $request->user();
        $name = (string) $request->validated('name');
        $this->assertUniqueCategoryName($user, $name, $category->id);

        $category->update(['name' => $name]);

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Updated custom skill category: {$category->name}");

        return redirect()->back()->with('success', "Custom category renamed to \"{$category->name}\".");
    }

    public function destroy(Request $request, TechStackCategory $category): RedirectResponse
    {
        Gate::authorize('manageCustom', $category);

        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $name = $category->name;
        $categoryId = $category->id;
        $currentCategoryIds = is_array($portfolio->skill_categories)
            ? array_values(array_map('intval', $portfolio->skill_categories))
            : [];

        if (in_array($categoryId, $currentCategoryIds, true)) {
            $portfolio->update([
                'skill_categories' => array_values(array_filter(
                    $currentCategoryIds,
                    fn (int $id) => $id !== $categoryId,
                )),
            ]);
        }

        $category->delete();

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Deleted custom skill category: {$name}");

        return redirect()->back()->with('success', "Custom category \"{$name}\" has been deleted.");
    }

    protected function assertUniqueCategoryName(User $user, string $name, ?int $ignoreCategoryId = null): void
    {
        $duplicate = TechStackCategory::availableFor($user)
            ->when($ignoreCategoryId, fn ($q) => $q->where('id', '!=', $ignoreCategoryId))
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'This skill category already exists.',
            ]);
        }
    }
}
