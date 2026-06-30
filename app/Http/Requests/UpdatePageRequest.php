<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pageId = $this->route('page')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('pages', 'slug')->ignore($pageId)],
            'template' => ['required', Rule::in(['standard', 'landing', 'article'])],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'seo_json' => ['required', 'json'],
            'sections_json' => ['required', 'json'],
        ];
    }
}
