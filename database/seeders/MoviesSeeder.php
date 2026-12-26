<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Movie;
use App\Support\FilmMedia;
use Illuminate\Database\Seeder;

/**
 * The films of the sample catalogue, from database/data/films.json. All of them are out of copyright in the United
 * States and come with a real poster, stills and, where the law lets us show it here, a recording. The ratings and the
 * prices are sample data.
 */
class MoviesSeeder extends Seeder
{
    public function run(): void
    {
        $genres = Category::pluck('id', 'species');
        $now = now();

        Movie::insert(array_values(array_map(fn (array $film) => [
            'title' => $film['title'],
            'original_title' => $film['original_title'],
            'description' => $film['description'],
            'category_id' => $genres[$film['genre']],
            'director' => $film['director'],
            'starring' => $film['starring'],
            'country' => $film['country'],
            'release_year' => $film['year'],
            'duration' => $film['minutes'],
            'rate' => $film['rate'],
            'price_day' => $film['price_day'],
            /* Nobody can rent what cannot be played afterwards. */
            'available' => isset($film['recording']) ? 'dostępny' : 'niedostępny',
            'media' => $film['slug'],
            'img_path' => null,
            'video_path' => '',
            'updated_at' => $now,
        ], FilmMedia::films())));
    }
}
