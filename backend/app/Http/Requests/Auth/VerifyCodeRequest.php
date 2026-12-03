<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCodeRequest extends FormRequest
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
            'code'  => ['required', 'string', 'digits:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'L’adresse email est obligatoire.',
            'email.regex'    => 'Seule une adresse professionnelle @sgs-gabon.com est autorisée.',
            'code.required'  => 'Le code de vérification à 8 chiffres est obligatoire.',
            'code.digits'    => 'Le code de vérification doit contenir exactement 8 chiffres.',
        ];
    }
}
