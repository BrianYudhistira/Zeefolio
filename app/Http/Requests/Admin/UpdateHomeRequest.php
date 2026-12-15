<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\PortfolioUser;
use App\Services\PortfolioService;
use App\Services\SeoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateHomeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('slug')) {
            $this->merge([
                'slug' => Str::slug((string) $this->input('slug')),
            ]);
        }

        if (is_array($this->input('social_media_links'))) {
            $normalizedLinks = [];
            foreach ($this->input('social_media_links', []) as $key => $val) {
                $trimmed = is_string($val) ? trim($val) : null;
                $normalizedLinks[$key] = $trimmed !== '' ? $trimmed : null;
            }
            $this->merge(['social_media_links' => $normalizedLinks]);
        }
    }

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

        return [
            'greeting' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::notIn(PortfolioUser::RESERVED_SLUGS),
                Rule::unique('portfolio_users', 'slug')->ignore($portfolio?->id),
            ],
            'passions' => ['nullable', 'array'],
            'passions.*' => ['string', 'max:100'],
            'description' => ['required', 'string', 'min:' . SeoService::MIN_DESCRIPTION_LENGTH, 'max:2000'],
            'social_media_links' => ['nullable', 'array'],
            'social_media_links.github' => ['nullable', 'url:http,https', 'max:255'],
            'social_media_links.linkedin' => ['nullable', 'url:http,https', 'max:255'],
            'social_media_links.instagram' => ['nullable', 'url:http,https', 'max:255'],
            'social_media_links.website' => ['nullable', 'url:http,https', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ];
    }
}
