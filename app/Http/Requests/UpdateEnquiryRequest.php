<?php

namespace App\Http\Requests;

use App\Models\Enquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'priority' => ['required', Rule::in(Enquiry::PRIORITIES)],
            'assignee' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'tags' => ['nullable', 'string', 'max:500'],
            'next_action_at' => ['nullable', 'date'],
            'last_contact_at' => ['nullable', 'date'],
        ];
    }
}
