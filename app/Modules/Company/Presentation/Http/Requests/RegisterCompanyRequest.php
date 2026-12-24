<?php

namespace App\Modules\Company\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterCompanyRequest extends FormRequest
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

            'phone' => ['required', 'string', 'max:30'],

            'country' => ['required', 'string', 'size:2'],

            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('domains', 'domain'),
                Rule::notIn(config('tenancy.reserved_subdomains')),
            ],

            'admin_name' => [
                'required',
                'string',
                'max:255',
            ],

            'admin_email' => [
                'required',
                'email',
                'max:255',
            ],

            'admin_password' => [
                'required',
                'confirmed',
                Password::min(12),
            ],

            'terms_accepted' => ['required', 'accepted'],
        ];
    }
}
