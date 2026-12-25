<?php

/**
 * The drawn covers (App\Support\Cover): readable type, a plate for every
 * genre of the catalogue and a picture that does not change between visits.
 */

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Movie;
use App\Support\Cover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoverTest extends TestCase
{
    use ReadsContrast, RefreshDatabase;

    public function test_the_type_can_be_read_on_both_inks_of_every_genre(): void
    {
        foreach (Cover::plates() as $genre => [$ground, $shade]) {
            $this->assertGreaterThanOrEqual(4.5, $this->contrast(Cover::TYPE, $ground), "$genre ground");
            $this->assertGreaterThanOrEqual(4.5, $this->contrast(Cover::TYPE, $shade), "$genre shade");
        }
    }

    public function test_every_genre_draws_a_figure_of_its_own(): void
    {
        $figures = array_column(Cover::plates(), 3);
        $this->assertSame($figures, array_unique($figures));
        foreach (array_keys(Cover::plates()) as $genre) {
            $this->assertStringContainsString('<', Cover::for($genre, $genre)->shapes());
        }
    }

    public function test_a_title_always_gets_the_same_cover_and_another_title_a_different_one(): void
    {
        $this->assertSame(Cover::for('Diuna', 'Akcja')->shapes(), Cover::for('Diuna', 'Akcja')->shapes());
        $this->assertNotSame(Cover::for('Diuna', 'Akcja')->shapes(), Cover::for('Gladiator', 'Akcja')->shapes());
    }

    public function test_long_titles_get_smaller_type_and_unknown_genres_still_get_a_plate(): void
    {
        $this->assertGreaterThan(Cover::for('Pierwszy bardzo długi tytuł filmu o niczym', 'Akcja')->size(), Cover::for('Her', 'Akcja')->size());
        $this->assertNotSame('', Cover::for('Coś nowego', 'Gatunek dodany później')->shapes());
        $this->assertNotSame('', Cover::for('Bez gatunku', null)->shapes());
    }

    public function test_the_cover_is_silent_and_an_uploaded_picture_wins(): void
    {
        $movie = (new Movie)->forceFill(['title' => '<b>Her</b>', 'img_path' => 'img/default.jpg']);
        $movie->setRelation('category', (new Category)->forceFill(['species' => 'Dramat']));
        $this->blade('<x-cover :movie="$movie" />', ['movie' => $movie])
            ->assertSee('aria-hidden="true"', false)->assertSee('&lt;b&gt;Her', false)->assertDontSee('<img', false);

        $movie->img_path = 'img/'.str_repeat('a', 40).'.jpg';
        $this->blade('<x-cover :movie="$movie" />', ['movie' => $movie])->assertSee('<img', false);
    }
}
