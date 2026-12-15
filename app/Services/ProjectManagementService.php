<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PortfolioUser;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\TechStack;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectManagementService
{
    public function __construct(
        protected ImageOptimizationService $imageOptimizationService,
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    /**
     * Create a new portfolio project along with its tech stacks and showcase gallery.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<int, UploadedFile>>  $showcaseFilesByIndex
     */
    public function createProject(
        PortfolioUser $portfolio,
        User $user,
        array $validated,
        ?UploadedFile $coverImage,
        array $showcaseFilesByIndex,
    ): Project {
        $slug = $this->generateUniqueSlug($validated['slug'] ?? null, (string) $validated['title']);

        $disk = Storage::disk('public');
        $newFiles = [];
        $oldFilesToDelete = [];

        DB::beginTransaction();

        try {
            $imagePath = null;
            if ($coverImage instanceof UploadedFile) {
                $imagePath = $this->imageOptimizationService->storeOptimizedWebp(
                    $coverImage,
                    'portfolios/projects',
                    1280,
                    960,
                    82,
                    'public'
                );
                if (! $imagePath) {
                    throw new \RuntimeException('Failed to store uploaded project cover image.');
                }
                $newFiles[] = $imagePath;
            }

            [$techStackIds, $techStackNames] = $this->resolveTechStacks($user, $validated['tech_stack_ids'] ?? []);
            $resolvedProjectType = $this->resolveProjectType(
                $user,
                $validated['project_type'] ?? null,
                $validated['custom_project_type'] ?? null,
                'website'
            );

            $project = $portfolio->projects()->create([
                'title' => $validated['title'],
                'slug' => $slug,
                'type' => $validated['type'] ?? 'personal',
                'project_type' => $resolvedProjectType,
                'description' => $validated['description'],
                'demo_url' => $validated['demo_url'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'sort_order' => $validated['sort_order'] ?? 0,
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'image_path' => $imagePath,
                'tech_stack' => $techStackNames,
            ]);

            $project->techStacks()->sync($this->buildTechStackSyncPayload($techStackIds));
            $this->syncProjectShowcases(
                $project,
                is_array($validated['showcases'] ?? null) ? $validated['showcases'] : [],
                $showcaseFilesByIndex,
                $newFiles,
                $oldFilesToDelete
            );

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($newFiles as $newFile) {
                $disk->delete($newFile);
            }

            throw $e;
        }

        foreach (array_unique($oldFilesToDelete) as $oldFile) {
            $disk->delete($oldFile);
        }

        $this->portfolioService->forgetUserPortfolioCache((int) $user->id);

        return $project;
    }

    /**
     * Update an existing project while preserving clean existing cover/showcase paths (SEC-01 & PERF-14).
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<int, UploadedFile>>  $showcaseFilesByIndex
     */
    public function updateProject(
        PortfolioUser $portfolio,
        User $user,
        Project $project,
        array $validated,
        ?UploadedFile $coverImage,
        array $showcaseFilesByIndex,
    ): Project {
        $slug = ! empty($validated['slug'])
            ? Str::slug((string) $validated['slug'])
            : ($project->slug ?: $this->generateUniqueSlug(null, (string) $validated['title']));

        $disk = Storage::disk('public');
        $newFiles = [];
        $oldFilesToDelete = [];

        DB::beginTransaction();

        try {
            $oldImagePath = $project->image_path;
            $imagePath = $oldImagePath;

            if ($coverImage instanceof UploadedFile) {
                $uploadedCover = $this->imageOptimizationService->storeOptimizedWebp(
                    $coverImage,
                    'portfolios/projects',
                    1280,
                    960,
                    82,
                    'public'
                );
                if (! $uploadedCover) {
                    throw new \RuntimeException('Failed to store uploaded project cover image.');
                }

                $newFiles[] = $uploadedCover;
                if ($oldImagePath && is_string($oldImagePath) && ! str_starts_with($oldImagePath, 'http')) {
                    $oldFilesToDelete[] = $oldImagePath;
                }
                $imagePath = $uploadedCover;
            }

            [$techStackIds, $techStackNames] = $this->resolveTechStacks($user, $validated['tech_stack_ids'] ?? []);
            $resolvedProjectType = $this->resolveProjectType(
                $user,
                $validated['project_type'] ?? null,
                $validated['custom_project_type'] ?? null,
                $project->project_type ?: 'website'
            );

            $project->update([
                'title' => $validated['title'],
                'slug' => $slug,
                'type' => $validated['type'] ?? $project->type ?? 'personal',
                'project_type' => $resolvedProjectType,
                'description' => $validated['description'],
                'demo_url' => $validated['demo_url'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'sort_order' => $validated['sort_order'] ?? 0,
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'image_path' => $imagePath,
                'tech_stack' => $techStackNames,
            ]);

            $project->techStacks()->sync($this->buildTechStackSyncPayload($techStackIds));
            $this->syncProjectShowcases(
                $project,
                is_array($validated['showcases'] ?? null) ? $validated['showcases'] : [],
                $showcaseFilesByIndex,
                $newFiles,
                $oldFilesToDelete
            );

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($newFiles as $newFile) {
                $disk->delete($newFile);
            }

            throw $e;
        }

        foreach (array_unique($oldFilesToDelete) as $oldFile) {
            if ($oldFile && is_string($oldFile)) {
                $disk->delete($oldFile);
            }
        }

        $this->portfolioService->forgetUserPortfolioCache((int) $portfolio->user_id);

        return $project;
    }

    /**
     * Delete a project, detach relations, remove storage files, and clear portfolio cache.
     */
    public function deleteProject(PortfolioUser $portfolio, Project $project): string
    {
        $oldFilesToDelete = [];

        $coverImage = $project->image_path;
        if ($coverImage && is_string($coverImage) && ! str_starts_with($coverImage, 'http')) {
            $oldFilesToDelete[] = $coverImage;
        }

        foreach ($project->images as $showcase) {
            foreach ((array) $showcase->image_path as $path) {
                if ($path && is_string($path) && ! str_starts_with($path, 'http')) {
                    $oldFilesToDelete[] = $path;
                }
            }
        }

        $title = $project->title;

        DB::transaction(function () use ($project) {
            $project->images()->delete();
            $project->techStacks()->detach();
            $project->delete();
        });

        $disk = Storage::disk('public');
        foreach (array_unique($oldFilesToDelete) as $filePath) {
            $disk->delete($filePath);
        }

        $this->portfolioService->forgetUserPortfolioCache((int) $portfolio->user_id);

        return $title;
    }

    protected function generateUniqueSlug(?string $requestedSlug, string $title): string
    {
        $slug = ! empty($requestedSlug)
            ? Str::slug($requestedSlug)
            : Str::slug($title).'-'.Str::lower(Str::random(4));

        while (Project::where('slug', $slug)->exists()) {
            $slug = Str::slug($title).'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    /**
     * @param  array<int, int|string>  $requestedTechStackIds
     * @return array{0: list<int>, 1: list<string>}
     */
    protected function resolveTechStacks(User $user, array $requestedTechStackIds): array
    {
        $validTechStacks = TechStack::availableFor($user)
            ->whereIn('id', $requestedTechStackIds)
            ->get(['id', 'name'])
            ->keyBy('id');

        $techStackIds = array_values(array_map(
            'intval',
            array_filter($requestedTechStackIds, fn ($id) => $validTechStacks->has((int) $id))
        ));

        $techStackNames = array_values(array_map(
            fn (int $id) => $validTechStacks->get($id)->name,
            $techStackIds
        ));

        return [$techStackIds, $techStackNames];
    }

    /**
     * @param  list<int>  $techStackIds
     * @return array<int, array{sort_order: int}>
     */
    protected function buildTechStackSyncPayload(array $techStackIds): array
    {
        $syncPayload = [];
        foreach (array_values($techStackIds) as $index => $tsId) {
            $syncPayload[$tsId] = ['sort_order' => $index];
        }

        return $syncPayload;
    }

    protected function resolveProjectType(
        User $user,
        ?string $projectType,
        ?string $customProjectType,
        string $fallback = 'website',
    ): string {
        $customName = trim((string) $customProjectType);

        if ($customName !== '' && ($projectType === '__custom__' || $projectType === null || $projectType === '')) {
            $slug = Str::slug($customName) ?: Str::lower($customName);

            $category = ProjectCategory::availableFor($user)
                ->where(function ($q) use ($slug, $customName) {
                    $q->where('slug', $slug)
                        ->orWhereRaw('LOWER(name) = ?', [Str::lower($customName)]);
                })
                ->first();

            if (! $category) {
                $category = ProjectCategory::create([
                    'name' => $customName,
                    'slug' => $slug,
                    'is_global' => false,
                    'user_id' => $user->id,
                ]);
                $this->logService->infoLog('Portfolio', "Created custom project category: {$category->name} ({$category->slug})");
            }

            return $category->slug;
        }

        if ($projectType && $projectType !== '__custom__') {
            return trim($projectType);
        }

        return $fallback;
    }

    /**
     * @param  array<int, array<string, mixed>>  $submittedShowcases
     * @param  array<int, array<int, UploadedFile>>  $showcaseFilesByIndex
     * @param  list<string>  $newFiles
     * @param  list<string>  $oldFilesToDelete
     */
    protected function syncProjectShowcases(
        Project $project,
        array $submittedShowcases,
        array $showcaseFilesByIndex,
        array &$newFiles = [],
        array &$oldFilesToDelete = [],
    ): void {
        $existingShowcases = $project->images()->get()->keyBy('id');

        // Security (SEC-01): Whitelist only image paths that already belong to this project's showcases.
        $ownedPaths = $existingShowcases
            ->flatMap(fn ($sc) => (array) $sc->image_path)
            ->filter(fn ($p) => is_string($p) && trim($p) !== '')
            ->map(fn ($p) => trim($p))
            ->unique()
            ->values()
            ->all();

        $keptIds = [];

        foreach ($submittedShowcases as $index => $item) {
            $requestedExisting = isset($item['existing_images']) && is_array($item['existing_images'])
                ? array_values(array_filter(
                    array_map(fn ($p) => is_string($p) ? trim($p) : '', $item['existing_images']),
                    fn ($p) => $p !== ''
                ))
                : [];

            $existingPaths = array_values(array_intersect($requestedExisting, $ownedPaths));

            $uploadedFiles = $showcaseFilesByIndex[$index] ?? [];
            $newPaths = [];

            if (is_array($uploadedFiles)) {
                foreach ($uploadedFiles as $file) {
                    if ($file instanceof UploadedFile) {
                        $stored = $this->imageOptimizationService->storeOptimizedWebp(
                            $file,
                            'portfolios/projects',
                            1280,
                            960,
                            82,
                            'public'
                        );
                        if ($stored) {
                            $newPaths[] = $stored;
                            $newFiles[] = $stored;
                        }
                    }
                }
            }

            $finalPaths = array_values(array_merge($existingPaths, $newPaths));
            $title = isset($item['title']) ? trim((string) $item['title']) : null;
            $description = isset($item['description']) ? trim((string) $item['description']) : null;

            if ($finalPaths === [] && empty($title) && empty($description)) {
                continue;
            }

            $showcaseId = isset($item['id']) ? (int) $item['id'] : null;

            if ($showcaseId && $existingShowcases->has($showcaseId)) {
                $showcaseModel = $existingShowcases->get($showcaseId);
                $keptIds[] = $showcaseId;

                $oldPaths = is_array($showcaseModel->image_path)
                    ? $showcaseModel->image_path
                    : ($showcaseModel->image_path ? [$showcaseModel->image_path] : []);

                foreach ($oldPaths as $oldPath) {
                    if ($oldPath && is_string($oldPath) && ! in_array($oldPath, $existingPaths, true) && ! str_starts_with($oldPath, 'http')) {
                        $oldFilesToDelete[] = $oldPath;
                    }
                }

                $showcaseModel->update([
                    'title' => $title ?: null,
                    'description' => $description ?: null,
                    'image_path' => $finalPaths,
                ]);
            } else {
                $created = $project->images()->create([
                    'title' => $title ?: null,
                    'description' => $description ?: null,
                    'image_path' => $finalPaths,
                ]);
                $keptIds[] = $created->id;
            }
        }

        foreach ($existingShowcases as $oldId => $oldShowcase) {
            if (! in_array($oldId, $keptIds, true)) {
                $oldPaths = is_array($oldShowcase->image_path)
                    ? $oldShowcase->image_path
                    : ($oldShowcase->image_path ? [$oldShowcase->image_path] : []);

                foreach ($oldPaths as $oldPath) {
                    if ($oldPath && is_string($oldPath) && ! str_starts_with($oldPath, 'http')) {
                        $oldFilesToDelete[] = $oldPath;
                    }
                }

                $oldShowcase->delete();
            }
        }
    }
}
