<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchUsersRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'q' => 'required|string|min:3|max:100',
        ];
    }

    public function messages()
    {
        return [
            'q.required' => 'Pole q jest wymagane.',
            'q.min' => 'Wpisz co najmniej trzy znaki.',
            'q.string' => 'Pole q musi być ciągiem znaków.',
        ];
    }
}
