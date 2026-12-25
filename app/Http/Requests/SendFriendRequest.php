<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendFriendRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email' => 'required|string|email|max:255',
        ];
    }

    public function messages()
    {
        return [
            'email.required' => 'Pole email jest wymagane.',
            'email.email' => 'Pole email musi być prawidłowym adresem email.',
        ];
    }
}
