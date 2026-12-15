<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSkillRequest;
use App\Http\Requests\Admin\UpdateSkillRequest;
use App\Models\TechStack;
use App\Models\TechStackCategory;
use App\Models\User;
use App\Models\UserSkills;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SkillController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);

        $skills = $portfolio->userSkills()
            ->with('techStack.category')
            ->orderByDesc('proficiency_level')
            ->get();

        $techStacks = TechStack::with('category')
            ->availableFor($user)
            ->orderByDesc('is_global')
            ->orderBy('name')
            ->get();

        $categories = TechStackCategory::availableFor($user)
            ->orderBy('name')
            ->get();

        $savedCategoryIds = is_array($portfolio->skill_categories)
            ? array_values(array_filter(array_map('intval', $portfolio->skill_categories)))
            : [];

        $validCategoryIds = $categories->pluck('id')->all();
        $selectedCategoryIds = array_values(array_intersect($savedCategoryIds, $validCategoryIds));

        if ($selectedCategoryIds === []) {
            $selectedCategoryIds = $skills
                ->map(fn ($skill) => $skill->techStack?->category_id)
                ->filter()
                ->unique()
                ->take(3)
                ->values()
                ->all();

            if ($selectedCategoryIds === [] && $categories->isNotEmpty()) {
                $selectedCategoryIds = $categories->take(3)->pluck('id')->all();
            }
        }

        return Inertia::render('Admin/Skills/Index', [
            'skills' => $skills,
            'techStacks' => $techStacks,
            'categories' => $categories,
            'selectedCategoryIds' => array_slice($selectedCategoryIds, 0, 4),
        ]);
    }

    public function store(StoreSkillRequest $request): RedirectResponse
    {
        $user = $request->user();
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $validated = $request->validated();

        if ($request->input('mode', 'existing') === 'custom') {
            $makeGlobal = ($user->can('settings.manage') || $user->can('skills.promote'))
                && ($validated['is_global'] ?? false);

            $resolvedCategoryId = $this->resolveSkillCategoryId(
                $user,
                $validated['custom_category'] ?? null,
                $validated['category_id'] ?? null,
                $makeGlobal,
            );

            $techStack = TechStack::firstOrCreate(
                [
                    'name' => $validated['custom_name'],
                    'user_id' => $makeGlobal ? null : $user->id,
                    'is_global' => $makeGlobal,
                ],
                [
                    'icon' => ($validated['icon'] ?? '') !== '' ? trim((string) $validated['icon']) : null,
                    'category_id' => $resolvedCategoryId,
                ]
            );
        } else {
            $techStack = TechStack::availableFor($user)->findOrFail($validated['tech_stack_id']);
        }

        $exists = $portfolio->userSkills()
            ->where('tech_stack_id', $techStack->id)
            ->exists();

        if ($exists) {
            return redirect()->back()->withErrors([
                'tech_stack_id' => 'This skill is already in your active skills list.',
            ]);
        }

        $portfolio->userSkills()->create([
            'tech_stack_id' => $techStack->id,
            'proficiency_level' => $validated['proficiency_level'],
        ]);

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Added skill: {$techStack->name}");

        return redirect()->back()->with('success', "Skill \"{$techStack->name}\" has been added.");
    }

    public function update(UpdateSkillRequest $request, UserSkills $skill): RedirectResponse
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        Gate::authorize('manage', [$skill, $portfolio]);

        $validated = $request->validated();
        $skillName = $skill->techStack?->name ?? "#{$skill->id}";

        $skill->update($validated);
        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Updated skill: {$skillName} (Level {$validated['proficiency_level']})");

        return redirect()->back()->with('success', "Skill \"{$skillName}\" level updated.");
    }

    public function destroy(Request $request, UserSkills $skill): RedirectResponse
    {
        $user = $request->user();
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        Gate::authorize('manage', [$skill, $portfolio]);

        $techStack = $skill->techStack;
        $skillName = $techStack?->name ?? "#{$skill->id}";
        $skill->delete();

        if (
            $techStack &&
            ! $techStack->is_global &&
            $techStack->user_id === $user->id &&
            ! UserSkills::where('tech_stack_id', $techStack->id)->exists() &&
            ! $techStack->projects()->exists()
        ) {
            $techStack->delete();
        }

        $this->clearPortfolioCache($request);
        $this->logService->infoLog('Skills', "Deleted skill: {$skillName}");

        return redirect()->back()->with('success', "Skill \"{$skillName}\" has been removed.");
    }

    protected function resolveSkillCategoryId(
        User $user,
        ?string $customCategory,
        mixed $categoryId,
        bool $makeGlobal = false,
    ): ?int {
        $customCategoryName = trim((string) $customCategory);

        if ($customCategoryName !== '') {
            return TechStackCategory::findOrCreateForUser($user, $customCategoryName, $makeGlobal)->id;
        }

        return $categoryId ? (int) $categoryId : null;
    }
}
