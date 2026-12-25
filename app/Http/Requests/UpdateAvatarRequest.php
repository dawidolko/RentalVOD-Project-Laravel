<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'avatar' => 'required|file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
        ];
    }

    public function messages()
    {
        return [
            'avatar.required' => 'Musisz wybrać plik.',
            'avatar.image' => 'Plik musi być obrazem.',
            'avatar.mimes' => 'Dozwolone są pliki JPG, PNG i WEBP.',
            'avatar.max' => 'Plik może mieć najwyżej 2 MB.',
            'avatar.dimensions' => 'Obraz może mieć najwyżej 4000 na 4000 pikseli.',
        ];
    }
}
