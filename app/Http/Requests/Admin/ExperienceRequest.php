<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Services\PortfolioService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(PortfolioService $portfolioService): array
    {
        $portfolio = $this->user() ? $portfolioService->getPortfolio($this->user()) : null;
        $portfolioId = $portfolio?->id ?? 0;

        return [
            'company' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['required', 'string'],
            'tech_stack' => ['nullable', 'string', 'max:500'],
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => [
                'integer',
                Rule::exists('user_skills', 'tech_stack_id')->where('portfolio_user_id', $portfolioId),
            ],
        ];
    }
}
