<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('slug')) {
            $this->merge([
                'slug' => Str::slug((string) $this->input('slug')),
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        /** @var Project|null $project */
        $project = $this->route('project');

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                $project
                    ? Rule::unique('projects', 'slug')->ignore($project->id)
                    : Rule::unique('projects', 'slug'),
            ],
            'type' => ['nullable', 'string', 'max:50'],
            'project_type' => ['nullable', 'string', 'max:100'],
            'custom_project_type' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string'],
            'demo_url' => ['nullable', 'url:http,https', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'tech_stack_ids' => ['nullable', 'array'],
            'tech_stack_ids.*' => [
                'integer',
                Rule::exists('tech_stacks', 'id')->where(function ($query) use ($user) {
                    $query->where('is_global', true);
                    if ($user) {
                        $query->orWhere('user_id', $user->id);
                    }
                }),
            ],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'showcases' => ['nullable', 'array'],
            'showcases.*.id' => ['nullable', 'integer'],
            'showcases.*.title' => ['nullable', 'string', 'max:255'],
            'showcases.*.description' => ['nullable', 'string', 'max:1000'],
            'showcases.*.existing_images' => ['nullable', 'array'],
            'showcases.*.existing_images.*' => ['nullable', 'string'],
            'showcases.*.new_images' => ['nullable', 'array'],
            'showcases.*.new_images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];

        return $rules;
    }
}
