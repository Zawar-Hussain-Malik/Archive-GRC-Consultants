<?php

namespace App\Http\Requests;

use App\Models\Enquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePortalEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('client') !== null;
    }

    public function rules(): array
    {
        return [
            'framework' => ['nullable', 'required_without:service', Rule::in(Enquiry::frameworkOptions())],
            'service' => ['nullable', 'required_without:framework', Rule::in(Enquiry::serviceOptions())],
            'company_size' => ['nullable', Rule::in(array_keys(Enquiry::COMPANY_SIZE_OPTIONS))],
            'current_compliance_state' => ['nullable', Rule::in(array_keys(Enquiry::COMPLIANCE_STATE_OPTIONS))],
            'need_driver' => ['nullable', Rule::in(array_keys(Enquiry::NEED_DRIVER_OPTIONS))],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ];
    }
}
