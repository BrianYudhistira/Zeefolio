<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\TechStackCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSkillDisplayCategoriesRequest extends FormRequest
{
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

        return [
            'skill_categories' => ['required', 'array', 'min:1', 'max:4'],
            'skill_categories.*' => [
                'required',
                'integer',
                'distinct',
                TechStackCategory::availableExistsRule($user),
            ],
        ];
    }
}
