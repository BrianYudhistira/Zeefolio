<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\TechStackCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSkillRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('custom_name')) {
            $this->merge([
                'custom_name' => trim((string) $this->input('custom_name')),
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

        if ($this->input('mode', 'existing') === 'custom') {
            return [
                'mode' => ['nullable', 'string', 'in:custom,existing'],
                'custom_name' => ['required', 'string', 'max:100'],
                'icon' => ['nullable', 'string', 'max:255'],
                'category_id' => ['nullable', TechStackCategory::availableExistsRule($user)],
                'custom_category' => ['nullable', 'string', 'max:50'],
                'proficiency_level' => ['required', 'integer', 'min:1', 'max:5'],
                'is_global' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'mode' => ['nullable', 'string', 'in:custom,existing'],
            'tech_stack_id' => ['required', 'exists:tech_stacks,id'],
            'proficiency_level' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }
}
