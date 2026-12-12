<?php

namespace App\Http\Requests;

use App\Models\Enquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:80'],
            'company' => ['nullable', 'string', 'max:255'],
            'framework' => ['nullable', 'required_without:service', Rule::in(Enquiry::frameworkOptions())],
            'service' => ['nullable', 'required_without:framework', Rule::in(Enquiry::serviceOptions())],
            'company_size' => ['nullable', Rule::in(array_keys(Enquiry::COMPANY_SIZE_OPTIONS))],
            'current_compliance_state' => ['nullable', Rule::in(array_keys(Enquiry::COMPLIANCE_STATE_OPTIONS))],
            'need_driver' => ['nullable', Rule::in(array_keys(Enquiry::NEED_DRIVER_OPTIONS))],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
            'source' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(Enquiry::STATUSES)],
            'priority' => ['required', Rule::in(Enquiry::PRIORITIES)],
            'assignee' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:500'],
            'next_action_at' => ['nullable', 'date'],
        ];
    }
}
