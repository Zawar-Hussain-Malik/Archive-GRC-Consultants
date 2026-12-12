<?php

namespace App\Http\Requests;

use App\Models\ClientUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientPortalUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('client_users', 'email')->ignore($this->route('clientUser')),
            ],
            'role' => ['required', Rule::in(array_keys(ClientUser::ROLE_LABELS))],
        ];
    }
}
