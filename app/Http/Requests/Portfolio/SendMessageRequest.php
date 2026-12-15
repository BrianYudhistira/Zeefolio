<?php

declare(strict_types=1);

namespace App\Http\Requests\Portfolio;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SendMessageRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('email')) {
            $updates['email'] = Str::lower(trim((string) $this->input('email')));
        }

        if ($this->has('name')) {
            $updates['name'] = trim((string) $this->input('name'));
        }

        if ($updates !== []) {
            $this->merge($updates);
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'portfolio_slug' => ['nullable', 'string', 'max:100'],
        ];
    }
}
