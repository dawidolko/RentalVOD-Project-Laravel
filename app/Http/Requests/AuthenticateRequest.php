<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuthenticateRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages()
    {
        return [
            'email.required' => 'Pole email jest wymagane.',
            'email.email' => 'Pole email musi być poprawnym adresem email.',
            'email.max' => 'Pole email nie może przekraczać 255 znaków.',
            'password.required' => 'Pole hasło jest wymagane.',
            'password.string' => 'Pole hasło musi być ciągiem znaków.',
        ];
    }
}
