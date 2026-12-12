<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'array'],
            'content.brand.name' => ['required', 'string', 'max:120'],
            'content.brand.short_name' => ['required', 'string', 'max:80'],
            'content.brand.suffix' => ['nullable', 'string', 'max:80'],
            'content.brand.mark' => ['required', 'string', 'max:8'],
            'content.header.*_label' => ['required', 'string', 'max:80'],
            'content.header.*_href' => ['required', 'string', 'max:255'],
            'content.navigation' => ['required', 'array'],
            'content.navigation.*' => ['nullable', 'array', 'max:12'],
            'content.navigation.*.*.label' => ['nullable', 'string', 'max:100'],
            'content.navigation.*.*.href' => ['nullable', 'string', 'max:255'],
            'content.footer.summary' => ['required', 'string', 'max:500'],
            'content.footer.navigation_heading' => ['required', 'string', 'max:80'],
            'content.footer.tagline' => ['required', 'string', 'max:180'],
            'content.footer.copyright' => ['required', 'string', 'max:180'],
            'content.contact.email' => ['nullable', 'email', 'max:255'],
            'content.contact.phones' => ['nullable', 'array', 'max:6'],
            'content.contact.phones.*.label' => ['nullable', 'string', 'max:80'],
            'content.contact.phones.*.number' => ['nullable', 'string', 'max:80'],
            'content.testimonials' => ['nullable', 'array', 'max:20'],
            'content.testimonials.*.quote' => ['nullable', 'string', 'max:1000'],
            'content.testimonials.*.name' => ['nullable', 'string', 'max:120'],
            'content.testimonials.*.company' => ['nullable', 'string', 'max:120'],
            'content.testimonials.*.role' => ['nullable', 'string', 'max:120'],
        ];
    }
}
