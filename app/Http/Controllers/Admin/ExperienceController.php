<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExperienceRequest;
use App\Models\Experience;
use App\Models\PortfolioUser;
use App\Models\TechStack;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExperienceController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    public function index(Request $request): Response
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);

        return Inertia::render('Admin/Experiences/Index', [
            'experiences' => $portfolio->experiences()->get(),
            'skills' => $this->formatSkillOptions($portfolio),
        ]);
    }

    public function store(ExperienceRequest $request): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $validated = $this->prepareExperiencePayload($request, $portfolio);

        return $this->saveAndReindexExperiences(
            $request,
            $portfolio,
            fn () => $portfolio->experiences()->create($validated),
            "Added experience at {$validated['company']}",
            'Experience added successfully.',
        );
    }

    public function update(ExperienceRequest $request, Experience $experience): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        Gate::authorize('manage', [$experience, $portfolio]);

        $validated = $this->prepareExperiencePayload($request, $portfolio);

        return $this->saveAndReindexExperiences(
            $request,
            $portfolio,
            fn () => $experience->update($validated),
            "Updated experience at {$validated['company']}",
            'Experience updated successfully.',
        );
    }

    public function destroy(Request $request, Experience $experience): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        Gate::authorize('manage', [$experience, $portfolio]);

        $company = $experience->company;

        return $this->saveAndReindexExperiences(
            $request,
            $portfolio,
            fn () => $experience->delete(),
            "Deleted experience at {$company}",
            'Experience deleted successfully.',
        );
    }

    protected function saveAndReindexExperiences(
        Request $request,
        PortfolioUser $portfolio,
        callable $operation,
        string $logMessage,
        string $flashMessage,
    ): RedirectResponse {
        DB::transaction(function () use ($portfolio, $operation): void {
            $operation();
            $this->syncSortOrderByStartDate($portfolio);
        });

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Portfolio', $logMessage);

        return redirect()->back()->with('success', $flashMessage);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function formatSkillOptions(PortfolioUser $portfolio): Collection
    {
        return $portfolio->userSkills()
            ->with('techStack.category')
            ->get()
            ->map(fn ($userSkill) => $userSkill->techStack)
            ->filter()
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (TechStack $stack) => [
                'id' => $stack->id,
                'name' => $stack->name,
                'icon' => $stack->icon,
                'category' => $stack->category?->name,
            ])
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function prepareExperiencePayload(ExperienceRequest $request, PortfolioUser $portfolio): array
    {
        $validated = $request->validated();

        if ($request->has('skill_ids')) {
            $validated['tech_stack'] = $this->resolveSkillNames($portfolio, $validated['skill_ids'] ?? []);
        }

        unset($validated['skill_ids']);

        return $validated;
    }

    /**
     * @param  array<int, int|string>  $rawSkillIds
     */
    protected function resolveSkillNames(PortfolioUser $portfolio, array $rawSkillIds): ?string
    {
        $skillIds = array_values(array_unique(array_map('intval', $rawSkillIds)));

        if ($skillIds === []) {
            return null;
        }

        $stacksById = $portfolio->userSkills()
            ->whereIn('tech_stack_id', $skillIds)
            ->with('techStack:id,name')
            ->get()
            ->pluck('techStack')
            ->filter()
            ->keyBy('id');

        $resolvedNames = collect($skillIds)
            ->map(fn (int $id) => $stacksById->get($id)?->name)
            ->filter()
            ->values()
            ->implode(', ');

        return $resolvedNames !== '' ? $resolvedNames : null;
    }

    protected function syncSortOrderByStartDate(PortfolioUser $portfolio): void
    {
        $ordered = $portfolio->experiences()
            ->reorder()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get(['id', 'sort_order']);

        foreach ($ordered as $order => $item) {
            if ((int) $item->sort_order !== $order) {
                $item->update(['sort_order' => $order]);
            }
        }
    }
}
