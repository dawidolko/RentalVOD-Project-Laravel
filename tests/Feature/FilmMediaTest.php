<?php

namespace Tests\Feature;

use App\Enums\StatusLoan;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Movie;
use App\Models\PremiumMovie;
use App\Models\User;
use App\Support\Cover;
use App\Support\FilmMedia;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The sample catalogue (database/data/films.json): every file it names is here, small enough and credited, the pages
 * show the pictures, and a recording plays only for a customer who has rented the film now.
 */
class FilmMediaTest extends TestCase
{
    use RefreshDatabase;

    private User $anna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['demo.enabled' => false]);
        $this->anna = User::where('email', 'anna.nowak@example.com')->sole();
    }

    private function film(string $slug): Movie
    {
        return Movie::where('media', $slug)->sole();
    }

    private function rent(User $user, Movie $film, int $from, int $to): void
    {
        Loan::forceCreate([
            'user_id' => $user->id, 'price' => 10, 'status' => StatusLoan::WYNAJEM,
            'start' => now()->addDays($from)->toDateString(), 'end' => now()->addDays($to)->toDateString(),
        ])->movies()->attach($film);
    }

    public function test_every_picture_and_recording_is_in_the_repository_and_credited(): void
    {
        $credits = file_get_contents(base_path('CREDITS.md'));
        $bytes = 0;

        foreach (FilmMedia::films() as $slug => $film) {
            $this->assertSame(['poster', 'still'], array_slice(array_column($film['pictures'], 'file'), 0, 2), $slug);

            foreach ($film['pictures'] as $picture) {
                foreach (['', '-small'] as $size) {
                    $file = public_path("storage/films/$slug/{$picture['file']}$size.webp");
                    $this->assertFileExists($file);
                    $this->assertSame('image/webp', getimagesize($file)['mime']);
                    $bytes += filesize($file);
                }
                $this->assertNotSame('', $picture['alt'].$picture['author'].$picture['licence']);
                $this->assertMatchesRegularExpression('#^https://(commons\.wikimedia\.org/wiki/File:|archive\.org/details/)#', $picture['source']);
                $this->assertStringContainsString($picture['source'], $credits);
            }

            if ($recording = FilmMedia::find($slug)->recording()) {
                $this->assertFileExists(FilmMedia::find($slug)->recordingPath());
                $this->assertSame('ftyp', substr(file_get_contents(FilmMedia::find($slug)->recordingPath(), length: 12), 4, 4));
                $this->assertStringContainsString($recording['source'], $credits);
                $bytes += filesize(FilmMedia::find($slug)->recordingPath());
            }
            /* Whoever cannot hear the speech reads it. */
            $this->assertSame(($recording['sound'] ?? '') === 'sound', FilmMedia::find($slug)->captionsPath() !== null, $slug);
            if ($captions = FilmMedia::find($slug)->captionsPath()) {
                $this->assertStringStartsWith("WEBVTT\n", file_get_contents($captions));
            }
        }

        $this->assertLessThan(62 * 1024 * 1024, $bytes);
    }

    public function test_only_a_film_with_a_recording_can_be_rented(): void
    {
        foreach (Movie::all() as $movie) {
            $this->assertSame($movie->media()->recording() !== null, $movie->isAvailable(), $movie->title);
        }

        $film = $this->film('metropolis');
        $this->actingAs($this->anna)->post(route('cart.add', ['movie_id' => $film->id]));
        $this->get('/cart')->assertDontSee($film->title);
        $this->get(route('movies.show', $film->id))->assertSee('mogą jeszcze trwać')->assertDontSee('Dodaj do koszyka');
    }

    public function test_the_pages_show_pictures_of_the_films(): void
    {
        $film = $this->film('charade');

        $this->get('/')->assertOk()->assertSee('films/charade/still.webp')->assertSee('films/charade/poster.webp');
        $page = $this->get(route('movies.show', $film->id))->assertOk()->assertSee('data-gallery', false);
        foreach ($film->media()->gallery() as $picture) {
            $page->assertSee($picture['url'])->assertSee($picture['alt']);
        }
        $this->actingAs($this->anna)->get('/movies/image/'.$film->id)->assertRedirect($film->media()->still());
        $this->get('/movies/image/99999')->assertNotFound();
    }

    public function test_a_recording_plays_only_while_the_film_is_rented(): void
    {
        $film = $this->film('charade');
        $url = route('loans.recording', $film);
        Loan::query()->delete();

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->anna)->get($url)->assertForbidden();
        $this->get(route('loans.captions', $film))->assertForbidden();

        $this->rent($this->anna, $film, -5, -1);
        $this->get($url)->assertForbidden();
        $this->rent($this->anna, $film, 1, 3);
        $this->get($url)->assertForbidden();

        $this->rent($this->anna, $film, 0, 1);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $this->get($url, ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Length', 100);
        $this->get(route('loans.captions', $film))->assertOk();
        $this->get(route('loans.show', $film))->assertOk()->assertSee($url)->assertSee('kind="captions"', false);

        PremiumMovie::forceCreate(['user_id' => $this->anna->id, 'movie_id' => $film->id]);
        $this->get(route('loans.premium', $film->id))->assertOk()->assertSee($url);

        $this->actingAs(User::whereKeyNot($this->anna->id)->where('role_id', 2)->first())->get($url)->assertForbidden();
    }

    public function test_nginx_sends_the_recording_after_the_rental_is_checked(): void
    {
        $film = $this->film('charade');
        Loan::query()->delete();
        $server = ['FILMS_ACCEL' => '/_films/'];

        $this->actingAs($this->anna)->call('GET', route('loans.recording', $film), server: $server)
            ->assertForbidden()->assertHeaderMissing('X-Accel-Redirect');
        $this->rent($this->anna, $film, 0, 1);
        $this->call('GET', route('loans.recording', $film), server: $server)
            ->assertOk()->assertHeader('X-Accel-Redirect', '/_films/charade.mp4')->assertHeader('Content-Type', 'video/mp4');
        $this->call('GET', route('loans.recording', $this->film('metropolis')), server: $server)->assertForbidden();
    }

    public function test_the_player_names_the_author_and_the_licence_of_an_open_film(): void
    {
        $film = $this->film('sintel');
        $this->rent($this->anna, $film, 0, 1);

        $this->actingAs($this->anna)->get(route('loans.show', $film))->assertOk()
            ->assertSee('Blender Foundation, licencja')->assertSee('https://creativecommons.org/licenses/by/3.0/');
    }

    public function test_the_catalogue_is_filtered_by_length_and_decade(): void
    {
        $this->get('/movies?length=short&sort_by=length2')->assertOk()
            ->assertSee('Podróż na Księżyc')->assertDontSee('<a href="'.route('movies.show', $this->film('charade')->id).'"', false);
        $this->get('/movies?decade=1960')->assertOk()
            ->assertSee('Szarada')->assertDontSee('<a href="'.route('movies.show', $this->film('metropolis')->id).'"', false);
        $this->get('/movies?length=long&decade=1900')->assertOk()->assertSee('Wyczyść filtry');
        $this->assertSame(Movie::count(), array_sum(array_map(fn ($key) => Movie::ofLength($key)->count(), array_keys(Movie::LENGTHS))));
    }

    public function test_the_menus_list_only_genres_that_have_films(): void
    {
        $empty = Category::create(['species' => 'Gatunek bez filmu']);

        $this->get('/')->assertOk()->assertDontSee($empty->species)->assertSee('Komedia');
    }

    public function test_the_credits_page_names_every_source(): void
    {
        $page = $this->get(route('credits'))->assertOk();
        foreach (FilmMedia::films() as $film) {
            $page->assertSee($film['title'])->assertSee($film['pictures'][0]['source']);
        }
        $page->assertSee('<a href="https://creativecommons.org/licenses/by/3.0/">CC BY 3.0</a>', false);
        $this->get('/')->assertSee(route('credits'));
        $this->get('/sitemap.xml')->assertSee(route('credits'));
    }

    public function test_a_film_of_an_older_installation_keeps_its_drawn_cover_and_its_player(): void
    {
        $genre = Category::firstOrCreate(['species' => 'Naukowa-fikcja']);
        $film = Movie::create([
            'title' => 'Dawny film', 'description' => 'Opis.', 'category_id' => $genre->id, 'director' => 'Ktoś', 'release_year' => 2010,
            'duration' => 100, 'rate' => 8, 'img_path' => 'img/dawny.jpg', 'video_path' => 'YoHD9XEInc0', 'price_day' => 10, 'available' => 'dostępny',
        ]);
        $this->assertEquals(Cover::for('Dawny film', 'Science fiction'), Cover::for('Dawny film', 'Naukowa-fikcja'));

        $this->get(route('movies.show', $film->id))->assertOk()->assertSee('rv-cover__type', false)->assertDontSee('class="rv-frames', false);
        $this->rent($this->anna, $film, 0, 1);
        $this->actingAs($this->anna)->get(route('loans.show', $film))->assertOk()->assertSee('youtube-nocookie.com/embed/YoHD9XEInc0');
        $this->get(route('loans.recording', $film))->assertNotFound();
    }

    public function test_the_administrator_edits_a_film_with_a_recording_without_an_address_in_youtube(): void
    {
        $film = $this->film('charade');
        $data = ['title' => 'Szarada', 'description' => 'Nowy opis.', 'category_id' => $film->category_id, 'director' => 'Stanley Donen', 'release_year' => 1963,
            'duration' => 113, 'rate' => 8.6, 'price_day' => 14, 'available' => 'dostępny', 'video_path' => '', 'starring' => 'Cary Grant'];
        $this->actingAs(User::where('role_id', 1)->first());

        $this->put(route('admin.updateMovie', $film->id), $data)->assertSessionHasNoErrors();
        $this->assertSame('Nowy opis.', $film->fresh()->description);
        $this->assertSame('charade', $film->fresh()->getAttribute('media'));

        $this->put(route('admin.updateMovie', $this->film('metropolis')->id), $data)->assertSessionHasErrors('video_path');
    }

    public function test_the_profile_and_the_orders_start_with_the_newest(): void
    {
        $this->actingAs($this->anna)->get('/profile')->assertOk()->assertSeeInOrder(['Jeszcze wyżej!', 'Podróż na Księżyc', 'Generał'])
            ->assertSee(route('loans.show', $this->film('safety-last')->id));
    }
}
