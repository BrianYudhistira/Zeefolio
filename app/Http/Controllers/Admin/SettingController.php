<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\TechStack;
use App\Models\TechStackCategory;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $globalSkills = TechStack::with('category')
            ->where('is_global', true)
            ->orderBy('name')
            ->get();

        $categories = TechStackCategory::global()
            ->withCount([
                'techStacks',
                'techStacks as global_skills_count' => fn ($q) => $q->where('is_global', true),
            ])
            ->orderBy('name')
            ->get();

        $projectCounts = Project::selectRaw('LOWER(project_type) as slug_key, COUNT(*) as aggregate')
            ->whereNotNull('project_type')
            ->groupBy('slug_key')
            ->pluck('aggregate', 'slug_key');

        $projectCategories = ProjectCategory::where('is_global', true)
            ->orderBy('name')
            ->get()
            ->map(function (ProjectCategory $cat) use ($projectCounts) {
                $cat->projects_count = (int) ($projectCounts[strtolower($cat->slug)] ?? 0);

                return $cat;
            });

        return Inertia::render('Admin/Settings/Index', [
            'globalSkills' => $globalSkills,
            'categories' => $categories,
            'projectCategories' => $projectCategories,
        ]);
    }
}
