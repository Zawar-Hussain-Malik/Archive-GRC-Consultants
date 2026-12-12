<?php

namespace App\Http\Requests;

use App\Models\EngagementDeliverable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEngagementDeliverableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(EngagementDeliverable::CATEGORY_LABELS))],
            'description' => ['nullable', 'string', 'max:5000'],
            'owner' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(EngagementDeliverable::STATUS_LABELS))],
            'due_at' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'client_visible' => ['nullable', 'boolean'],
        ];
    }
}
