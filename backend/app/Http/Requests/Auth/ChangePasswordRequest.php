<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password'         => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Le mot de passe actuel est obligatoire.',
            'password.required'         => 'Le nouveau mot de passe est obligatoire.',
            'password.confirmed'        => 'La confirmation du mot de passe ne correspond pas.',
            'password.different'        => 'Le nouveau mot de passe doit être différent de l’actuel.',
            'password.min'              => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.mixed'            => 'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
            'password.numbers'          => 'Le mot de passe doit contenir au moins un chiffre.',
            'password.symbols'          => 'Le mot de passe doit contenir au moins un caractère spécial (+, *, @, _, etc.).',
        ];
    }
}
