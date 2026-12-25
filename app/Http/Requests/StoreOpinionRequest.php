<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOpinionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'content' => 'required|string|min:1|max:1000',
            'movie_id' => 'required|integer|exists:movies,id',
        ];
    }

    public function messages()
    {
        return [
            'content.required' => 'Treść opinii jest wymagana.',
            'content.min' => 'Treść opinii musi mieć co najmniej 1 znak.',
            'content.max' => 'Treść opinii może mieć najwyżej 1000 znaków.',
            'movie_id.required' => 'ID filmu jest wymagane.',
            'movie_id.exists' => 'Podany film nie istnieje.',
        ];
    }
}
