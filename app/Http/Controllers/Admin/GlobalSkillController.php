<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GlobalSkillRequest;
use App\Models\TechStack;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GlobalSkillController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected LogService $logService,
        protected PortfolioService $portfolioService,
    ) {}

    public function store(GlobalSkillRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $skill = TechStack::create([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: null,
            'category_id' => $validated['category_id'] ?: null,
            'is_global' => true,
            'user_id' => null,
        ]);

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Added default skill: {$skill->name}");

        return redirect()->back()->with('success', "Default skill \"{$skill->name}\" has been added.");
    }

    public function update(GlobalSkillRequest $request, TechStack $techStack): RedirectResponse
    {
        if (! $techStack->is_global) {
            abort(403, 'Only default skills can be edited here.');
        }

        $validated = $request->validated();

        $techStack->update([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: null,
            'category_id' => $validated['category_id'] ?: null,
            'is_global' => true,
            'user_id' => null,
        ]);

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Updated default skill: {$techStack->name}");

        return redirect()->back()->with('success', "Default skill \"{$techStack->name}\" has been updated.");
    }

    public function destroy(Request $request, TechStack $techStack): RedirectResponse
    {
        if (! $techStack->is_global) {
            abort(403, 'Only default skills can be deleted here.');
        }

        $name = $techStack->name;
        $techStack->delete();

        $this->invalidateGlobalCatalog($request);
        $this->logService->adminLog('Settings', "Deleted default skill: {$name}");

        return redirect()->back()->with('success', "Default skill \"{$name}\" has been deleted.");
    }
}
