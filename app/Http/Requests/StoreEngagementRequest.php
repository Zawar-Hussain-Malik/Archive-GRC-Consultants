<?php

namespace App\Http\Requests;

use App\Models\Engagement;
use App\Models\Enquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEngagementRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'current_stage' => $this->input('current_stage', $this->route('engagement')?->current_stage ?? 'discovery'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'framework' => ['nullable', Rule::in(Enquiry::frameworkOptions([$this->route('engagement')?->framework]))],
            'service' => ['nullable', Rule::in(Enquiry::serviceOptions([$this->route('engagement')?->service]))],
            'title' => ['nullable', 'string', 'max:255'],
            'scope' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(Engagement::STATUSES)],
            'current_stage' => ['required', Rule::in(array_keys(Engagement::STAGE_LABELS))],
            'consultant_owner' => ['nullable', 'string', 'max:255'],
            'commercial_reference' => ['nullable', 'string', 'max:255'],
            'progress_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'client_summary' => ['nullable', 'string', 'max:5000'],
            'next_action' => ['nullable', 'string', 'max:2000'],
            'client_next_action' => ['nullable', 'string', 'max:2000'],
            'next_action_at' => ['nullable', 'date'],
            'started_at' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date', 'after_or_equal:started_at'],
        ];
    }
}
