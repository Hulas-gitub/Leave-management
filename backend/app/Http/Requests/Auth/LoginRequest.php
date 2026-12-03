<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public const SGS_EMAIL_REGEX = '/^[^@\s]+@sgs-gabon\.com$/i';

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
            'email'    => ['required', 'string', 'email:rfc', 'max:150', 'regex:' . self::SGS_EMAIL_REGEX],
            'password' => ['required', 'string', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'L’adresse email professionnelle est obligatoire.',
            'email.email'       => 'Veuillez saisir une adresse email valide.',
            'email.regex'       => 'Accès refusé : seule une adresse @sgs-gabon.com est autorisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ];
    }
}
