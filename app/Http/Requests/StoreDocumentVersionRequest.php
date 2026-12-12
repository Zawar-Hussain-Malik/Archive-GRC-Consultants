<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreDocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document' => [
                'required',
                File::types(config('documents.allowed_extensions'))->max(config('documents.max_upload_kb')),
            ],
            'release_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
