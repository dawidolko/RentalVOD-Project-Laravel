<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecommendMovieRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'friend_id' => 'required|integer',
        ];
    }

    public function messages()
    {
        return [
            'friend_id.required' => 'Pole friend_id jest wymagane.',
        ];
    }
}
