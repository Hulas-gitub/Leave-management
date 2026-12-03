<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => strtolower(trim((string) $this->input('email'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:150', 'regex:' . LoginRequest::SGS_EMAIL_REGEX],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'L’adresse email est obligatoire.',
            'email.email'    => 'Veuillez saisir une adresse email valide.',
            'email.regex'    => 'Seule une adresse professionnelle @sgs-gabon.com est autorisée.',
        ];
    }
}
