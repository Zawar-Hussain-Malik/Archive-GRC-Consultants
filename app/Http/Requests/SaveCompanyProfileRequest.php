<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveCompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['version' => ['required', 'integer', 'min:0'], 'website' => ['nullable', 'url:http,https', 'max:255'], 'people' => ['nullable', 'array', 'max:100']];
        foreach (['legal_name', 'trading_name', 'industry', 'registration_number', 'country', 'company_size'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:255'];
        }
        foreach (['services', 'sites', 'departments', 'processes', 'systems', 'suppliers', 'business_objectives'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:10000'];
        }
        foreach (['name', 'title', 'department', 'reports_to'] as $key) {
            $rules['people.*.'.$key] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
