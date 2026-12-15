<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\ProjectCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GlobalProjectCategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge([
                'name' => trim((string) $this->input('name')),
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
        /** @var ProjectCategory|null $projectCategory */
        $projectCategory = $this->route('projectCategory');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('project_categories', 'name')
                    ->where('is_global', true)
                    ->ignore($projectCategory?->id),
            ],
        ];
    }
}
