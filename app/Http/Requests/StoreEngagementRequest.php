<?php

namespace App\Http\Requests;

use App\Models\Engagement;
use App\Models\Enquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEngagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'framework' => ['nullable', Rule::in(Enquiry::FRAMEWORK_OPTIONS)],
            'service' => ['nullable', Rule::in(Enquiry::SERVICE_OPTIONS)],
            'status' => ['required', Rule::in(Engagement::STATUSES)],
            'progress_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date', 'after_or_equal:started_at'],
        ];
    }
}
