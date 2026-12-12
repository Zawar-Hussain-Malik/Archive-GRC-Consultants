<?php

namespace App\Http\Requests;

use App\Models\Client;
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
            'framework' => ['nullable', 'required_without:service', Rule::in(Enquiry::frameworkOptions([$this->route('enquiry')?->framework]))],
            'service' => ['nullable', 'required_without:framework', Rule::in(Enquiry::serviceOptions([$this->route('enquiry')?->service]))],
            'company_size' => ['nullable', Rule::in(array_keys(Enquiry::COMPANY_SIZE_OPTIONS))],
            'current_compliance_state' => ['nullable', Rule::in(array_keys(Enquiry::COMPLIANCE_STATE_OPTIONS))],
            'need_driver' => ['nullable', Rule::in(array_keys(Enquiry::NEED_DRIVER_OPTIONS))],
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'priority' => ['required', Rule::in(Enquiry::PRIORITIES)],
            'assignee' => ['nullable', 'string', 'max:255'],
            'client_id' => ['bail', 'nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! Client::whereKey($value)->exists()) {
                    $fail('Choose an accessible, active client record.');
                }
            }],
            'tags' => ['nullable', 'string', 'max:500'],
            'next_action_at' => ['nullable', 'date'],
            'last_contact_at' => ['nullable', 'date'],
        ];
    }
}
