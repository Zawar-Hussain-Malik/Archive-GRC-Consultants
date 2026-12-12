<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLandingPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seo_meta_title' => ['required', 'string', 'max:160'],
            'seo_meta_description' => ['nullable', 'string', 'max:320'],
            'hero.eyebrow' => ['nullable', 'string', 'max:120'],
            'hero.title' => ['required', 'string', 'max:180'],
            'hero.subtitle' => ['required', 'string', 'max:600'],
            'hero.primary_label' => ['required', 'string', 'max:80'],
            'hero.primary_href' => ['required', 'string', 'max:255'],
            'hero.secondary_label' => ['nullable', 'string', 'max:80'],
            'hero.secondary_href' => ['nullable', 'string', 'max:255'],
            'trust.items' => ['nullable', 'string', 'max:1000'],
            'services.eyebrow' => ['nullable', 'string', 'max:120'],
            'services.title' => ['required', 'string', 'max:180'],
            'services.intro' => ['nullable', 'string', 'max:600'],
            'why.eyebrow' => ['nullable', 'string', 'max:120'],
            'why.title' => ['required', 'string', 'max:180'],
            'why.body' => ['nullable', 'string', 'max:1000'],
            'why.linkLabel' => ['nullable', 'string', 'max:80'],
            'why.href' => ['nullable', 'string', 'max:255'],
            'standards.eyebrow' => ['nullable', 'string', 'max:120'],
            'standards.title' => ['required', 'string', 'max:180'],
            'standards.intro' => ['nullable', 'string', 'max:600'],
            'process.eyebrow' => ['nullable', 'string', 'max:120'],
            'process.title' => ['required', 'string', 'max:180'],
            'process.intro' => ['nullable', 'string', 'max:600'],
            'process.steps' => ['nullable', 'array', 'max:4'],
            'process.steps.*.description' => ['nullable', 'string', 'max:400'],
            'contact.title' => ['required', 'string', 'max:180'],
            'contact.body' => ['nullable', 'string', 'max:600'],
            'contact.submitLabel' => ['required', 'string', 'max:80'],
        ];
    }
}
