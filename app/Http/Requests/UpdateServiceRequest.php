<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('services', 'slug')->ignore($this->route('service'))],
            'short_title' => ['nullable', 'string', 'max:120'],
            'sentence' => ['nullable', 'string', 'max:180'],
            'meta' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'outputs' => ['nullable', 'string', 'max:3000'],
            'framework_ids' => ['nullable', 'array'],
            'framework_ids.*' => ['integer', 'exists:frameworks,id'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }
}
