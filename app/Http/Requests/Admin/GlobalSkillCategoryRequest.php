<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\TechStackCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GlobalSkillCategoryRequest extends FormRequest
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
        /** @var TechStackCategory|null $category */
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tech_stack_categories', 'name')
                    ->where('is_global', true)
                    ->ignore($category?->id),
            ],
        ];
    }
}
