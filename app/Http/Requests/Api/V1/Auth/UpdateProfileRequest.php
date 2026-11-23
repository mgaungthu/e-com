<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => [
                'sometimes',
                'bail',
                'required',
                'string',
                'max:30',
                'regex:/\A[0-9]+\z/',
                Rule::unique('users', 'phone')->ignore($this->user()),
            ],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter digits only.'];
    }
}
