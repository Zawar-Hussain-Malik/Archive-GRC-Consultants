<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConversationThreadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'engagement_id' => ['nullable', 'integer', 'exists:engagements,id'],
            'priority' => ['required', Rule::in(['normal', 'high'])],
            'body' => ['required', 'string', 'min:3', 'max:10000'],
        ];
    }
}
