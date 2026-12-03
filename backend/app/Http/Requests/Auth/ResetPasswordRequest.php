<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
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
            'email'       => ['required', 'string', 'email:rfc', 'max:150', 'regex:' . LoginRequest::SGS_EMAIL_REGEX],
            'reset_token' => ['required', 'string', 'min:32'],
            'password'    => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'       => 'L’adresse email est obligatoire.',
            'email.regex'          => 'Seule une adresse professionnelle @sgs-gabon.com est autorisée.',
            'reset_token.required' => 'La session de réinitialisation est invalide ou manquante.',
            'password.required'    => 'Le nouveau mot de passe est obligatoire.',
            'password.confirmed'   => 'La confirmation du mot de passe ne correspond pas.',
            'password.min'         => 'Le mot de passe doit contenir au moins 8 caractères.',
        ];
    }
}
