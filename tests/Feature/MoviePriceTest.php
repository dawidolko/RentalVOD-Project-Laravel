<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Loan;
use App\Models\Movie;
use App\Models\Opinion;
use App\Models\PremiumMovie;
use App\Models\Role;
use App\Models\User;
use App\Services\MovieService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * One price per film: the card, the film page, the cart and the saved order
 * all use MovieService::priceFor(). Also covers the profile page's queries.
 */
class MoviePriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function customer(): User
    {
        return User::forceCreate([
            'first_name' => 'Ola',
            'last_name' => 'Testowa',
            'email' => uniqid('u').'@example.com',
            'address' => 'ul. Testowa 1',
            'password' => 'Haslo12345&',
            'role_id' => Role::where('name', 'user')->value('id'),
        ])->fresh();
    }

    private function movie(array $overrides = []): Movie
    {
        $category = Category::query()->firstOrCreate(['species' => 'Dramat']);

        return Movie::query()->create(array_merge([
            'title' => 'Film testowy',
            'description' => 'Opis.',
            'category_id' => $category->id,
            'director' => 'Reżyser',
            'release_year' => 2020,
            'duration' => 120,
            'rate' => 7.5,
            'img_path' => 'img/test.jpg',
            'video_path' => 'abc123',
            'price_day' => 12.00,
            'available' => 'dostępny',
        ], $overrides));
    }

    /** The price block of the first film card or ticket in the HTML. */
    private function priceBlock(string $html): string
    {
        preg_match('#<span class="rv-price__amount">(.*?)</span>\s*<span class="rv-price__unit">#s', $html, $m);

        return trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<span class="visually-hidden">.*?</span>#s', '', $m[1] ?? ''))));
    }

    /**
     * Adds the film to the cart, sets a two-day rental and checks out.
     * Returns [cart price, loan price].
     */
    private function buy(Movie $movie): array
    {
        $this->actingAs($this->customer());
        $this->post(route('cart.add', $movie->id))->assertRedirect(route('cart.show'));
        $cartPrice = session('cart')[$movie->id]['price'];

        $this->get(route('cart.show'))->assertOk()
            ->assertSee(\App\Support\Polish::price($cartPrice));

        $this->post(route('cart.update', $movie->id), ['start' => now()->toDateString(), 'end' => now()->addDay()->toDateString()]);
        $this->post(route('checkout'))->assertRedirect(route('user.profile'));

        return [$cartPrice, (float) Loan::sole()->price];
    }

    public function test_with_promotions_on_card_page_cart_and_order_agree(): void
    {
        Cache::put('promotions_enabled', true);
        $movie = $this->movie(['price_day' => 12.00]);
        // 12.00 is in the 11-13 band: 3.79 off.
        $expected = app(MovieService::class)->priceFor($movie);
        $this->assertSame(8.21, $expected->price);
        $this->assertSame(12.0, $expected->regular);

        $card = $this->priceBlock($this->get(route('movies.index'))->assertOk()->getContent());
        $page = $this->priceBlock($this->get(route('movies.show', $movie->id))->assertOk()->getContent());
        $this->assertSame('12,00 zł 8,21 zł', $card, 'card: struck-out regular price first, then the price charged');
        $this->assertSame($card, $page);

        [$cartPrice, $loanPrice] = $this->buy($movie);
        $this->assertSame(8.21, $cartPrice);
        $this->assertSame(16.42, $loanPrice);
    }

    public function test_struck_out_price_is_never_lower_than_the_price_shown(): void
    {
        Cache::put('promotions_enabled', true);
        $service = app(MovieService::class);

        foreach ([3, 5, 9, 9.5, 10, 11, 12, 13, 14, 15, 15.01, 20] as $regular) {
            $price = $service->priceFor($this->movie(['price_day' => $regular]));
            $this->assertGreaterThanOrEqual(0, $price->price);
            if ($price->isPromo()) {
                $this->assertGreaterThan($price->price, $price->regular, "price_day $regular");
            }
        }
    }

    public function test_with_a_super_promotion_everything_shows_the_promotion(): void
    {
        Cache::put('promotions_enabled', true);
        // What AdminController::setSuperPromoPrice stores for 12.00 -> 6.00.
        $movie = $this->movie(['price_day' => 6.00, 'old_price' => 12.00, 'super_promo_price' => 6.00]);

        $card = $this->priceBlock($this->get(route('movies.index'))->getContent());
        $page = $this->priceBlock($this->get(route('movies.show', $movie->id))->getContent());
        $this->assertSame('12,00 zł 6,00 zł', $card);
        $this->assertSame($card, $page);

        [$cartPrice, $loanPrice] = $this->buy($movie);
        $this->assertSame(6.0, $cartPrice);
        $this->assertSame(12.0, $loanPrice);
    }

    public function test_with_promotions_off_the_regular_price_is_charged(): void
    {
        Cache::put('promotions_enabled', false);
        $movie = $this->movie(['price_day' => 12.00]);

        $card = $this->priceBlock($this->get(route('movies.index'))->getContent());
        $page = $this->priceBlock($this->get(route('movies.show', $movie->id))->getContent());
        $this->assertSame('12,00 zł', $card);
        $this->assertSame($card, $page);

        [$cartPrice, $loanPrice] = $this->buy($movie);
        $this->assertSame(12.0, $cartPrice);
        $this->assertSame(24.0, $loanPrice);
    }

    public function test_checkout_charges_todays_price_not_the_one_kept_in_the_session(): void
    {
        Cache::put('promotions_enabled', false);
        $movie = $this->movie(['price_day' => 12.00]);
        $this->actingAs($this->customer());
        $this->post(route('cart.add', $movie->id));
        $this->post(route('cart.update', $movie->id), ['start' => '2026-12-10', 'end' => '2026-12-10']);

        Cache::put('promotions_enabled', true);
        $this->post(route('checkout'))->assertRedirect(route('user.profile'));

        $this->assertSame(8.21, (float) Loan::sole()->price);
    }

    public function test_profile_queries_do_not_grow_with_the_number_of_rows(): void
    {
        $user = $this->customer();
        $count = function () use ($user) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            // A fresh model each time, so relations cached on it by an earlier
            // request do not hide queries.
            $this->actingAs($user->fresh())->get(route('user.profile'))->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        $addLoan = function (int $i) use ($user) {
            $movie = $this->movie(['title' => 'Film '.$i]);
            $loan = Loan::create(['start' => '2026-12-01', 'end' => '2026-12-02', 'price' => 10, 'status' => 'wynajem', 'user_id' => $user->id]);
            $loan->movies()->attach($movie->id);
            PremiumMovie::create(['user_id' => $user->id, 'movie_id' => $movie->id]);
            Opinion::create(['user_id' => $user->id, 'movie_id' => $movie->id, 'content' => 'Dobry film '.$i]);
        };

        $addLoan(1);
        $count(); // first visit creates the loyalty points row
        $withOne = $count();
        $addLoan(2);
        $addLoan(3);
        $withThree = $count();

        $this->assertSame($withOne, $withThree, 'one more query per table row means an N+1');
    }
}
