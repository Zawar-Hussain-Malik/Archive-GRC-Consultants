<?php

namespace App\Http\Requests;

use App\Models\ClientUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientPortalUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:client_users,email'],
            'role' => ['required', Rule::in(array_keys(ClientUser::ROLE_LABELS))],
            'send_invitation' => ['nullable', 'boolean'],
        ];
    }
}
