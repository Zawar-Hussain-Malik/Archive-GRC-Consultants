<?php

namespace App\Http\Requests;

use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientPortalProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_users', 'email')->ignore($this->user('client'))],
            'phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['required', Rule::in(DateTimeZone::listIdentifiers())],
            'portal_updates' => ['nullable', 'boolean'],
            'email_updates' => ['nullable', 'boolean'],
        ];
    }
}
