<?php

/* needsYouTube: A film that can be rented needs something to play: its own recording or an address in YouTube. */

namespace App\Http\Requests;

use App\Models\Movie;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMovieRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'director' => 'required|string|max:100',
            'release_year' => 'required|integer|min:1800|max:2155',
            'duration' => 'required|integer|min:0|max:500',
            'rate' => 'required|numeric|min:0|max:10',
            'video_path' => [Rule::requiredIf(fn () => $this->needsYouTube()), 'nullable', 'string', 'regex:/^[A-Za-z0-9_-]{6,20}$/'],
            'price_day' => 'required|numeric|min:0|max:999999',
            'original_title' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:100',
            'starring' => 'nullable|string|max:255',
            'available' => 'required|in:dostępny,niedostępny',
            'category_id' => 'required|integer|exists:categories,id',
            'img_path' => 'nullable|file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
        ];
    }

    private function needsYouTube(): bool
    {
        return $this->input('available') === 'dostępny' && ! Movie::find($this->route('id'))?->media()?->recording();
    }

    public function messages()
    {
        return [
            'original_title.max' => 'Tytuł oryginalny nie może przekraczać 255 znaków.',
            'country.max' => 'Pole kraj nie może przekraczać 100 znaków.',
            'starring.max' => 'Pole obsada nie może przekraczać 255 znaków.',
            'title.required' => 'Pole tytuł jest wymagane.',
            'title.string' => 'Pole tytuł musi być ciągiem znaków.',
            'title.max' => 'Pole tytuł nie może przekraczać 255 znaków.',
            'description.required' => 'Pole opis jest wymagane.',
            'description.string' => 'Pole opis musi być ciągiem znaków.',
            'director.required' => 'Pole reżyser jest wymagane.',
            'director.string' => 'Pole reżyser musi być ciągiem znaków.',
            'director.max' => 'Pole reżyser nie może przekraczać 100 znaków.',
            'release_year.required' => 'Pole rok premiery jest wymagane.',
            'release_year.integer' => 'Pole rok premiery musi być liczbą całkowitą.',
            'release_year.min' => 'Pole rok premiery musi być większe lub równe 1800.',
            'release_year.max' => 'Pole rok premiery musi być mniejsze lub równe 2155.',
            'duration.required' => 'Pole czas trwania jest wymagane.',
            'duration.integer' => 'Pole czas trwania musi być liczbą całkowitą.',
            'duration.min' => 'Pole czas trwania musi być większe lub równe 0.',
            'duration.max' => 'Pole czas trwania musi być mniejsze lub równe 500.',
            'rate.required' => 'Pole ocena jest wymagane.',
            'rate.numeric' => 'Pole ocena musi być liczbą.',
            'rate.min' => 'Pole ocena musi być większe lub równe 0.',
            'rate.max' => 'Pole ocena musi być mniejsze lub równe 10.',
            'video_path.required' => 'Film, który można wypożyczyć, musi mieć nagranie. Podaj identyfikator filmu w YouTube.',
            'video_path.string' => 'Pole ścieżka wideo musi być ciągiem znaków.',
            'video_path.regex' => 'Podaj sam identyfikator filmu w YouTube, na przykład YoHD9XEInc0.',
            'price_day.required' => 'Pole cena za dzień jest wymagane.',
            'price_day.numeric' => 'Pole cena za dzień musi być liczbą.',
            'price_day.min' => 'Pole cena za dzień musi być większe lub równe 0.',
            'available.required' => 'Pole dostępność jest wymagane.',
            'available.in' => 'Pole dostępność musi być jedną z wartości: dostępny, niedostępny.',
            'category_id.required' => 'Pole kategoria jest wymagane.',
            'category_id.integer' => 'Pole kategoria musi być liczbą całkowitą.',
            'category_id.exists' => 'Wybrana kategoria nie istnieje.',
            'img_path.image' => 'Pole obraz musi być obrazem.',
            'img_path.mimes' => 'Pole obraz musi być plikiem JPG, PNG albo WEBP.',
            'img_path.max' => 'Pole obraz nie może przekraczać 2048 kilobajtów.',
        ];
    }
}
