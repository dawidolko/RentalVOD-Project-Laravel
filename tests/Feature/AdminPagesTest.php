<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Loan;
use App\Models\Movie;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Admin pages that used to return 500 (missing views, a missing relation and
 * a missing controller method) and the routes that blocked route:cache or
 * let anyone change a price.
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function user(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Ola',
            'last_name' => 'Testowa',
            'email' => uniqid('u').'@example.com',
            'address' => 'ul. Testowa 1, Rzeszów',
            'password' => 'Haslo12345&',
            'role_id' => Role::where('name', $role)->value('id'),
        ], $overrides))->fresh();
    }

    private function movie(array $overrides = []): Movie
    {
        $category = Category::query()->firstOrCreate(['species' => 'Dramat']);

        return Movie::query()->create(array_merge([
            'title' => 'Film testowy',
            'description' => 'Opis filmu testowego.',
            'category_id' => $category->id,
            'director' => 'Reżyser Testowy',
            'release_year' => 2020,
            'duration' => 120,
            'rate' => 7.5,
            'img_path' => 'img/test.jpg',
            'video_path' => 'abc123',
            'price_day' => 12.00,
            'available' => 'dostępny',
        ], $overrides));
    }

    private function loanFor(User $user, Movie $movie, float $price = 24.0): Loan
    {
        $loan = Loan::create([
            'start' => '2026-12-01',
            'end' => '2026-12-02',
            'price' => $price,
            'status' => 'wynajem',
            'user_id' => $user->id,
        ]);
        $loan->movies()->attach($movie->id);

        return $loan;
    }

    /** @return array<string, array{0: string}> */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'edit user' => ['editUser'],
            'user orders' => ['userOrders'],
            'edit movie' => ['editMovie'],
        ];
    }

    private function urlFor(string $page, User $customer, Movie $movie): string
    {
        return match ($page) {
            'dashboard' => '/admin',
            'editUser' => '/admin/users/edit/'.$customer->id,
            'userOrders' => '/admin/users/'.$customer->id.'/orders',
            'editMovie' => '/admin/movies/edit/'.$movie->id,
        };
    }

    #[DataProvider('adminPages')]
    public function test_admin_page_opens_for_an_admin(string $page): void
    {
        $customer = $this->user('user', ['first_name' => 'Kasia', 'email' => 'kasia@example.com']);
        $movie = $this->movie(['title' => 'Incepcja']);
        $this->loanFor($customer, $movie);

        $this->actingAs($this->user('admin'))
            ->get($this->urlFor($page, $customer, $movie))
            ->assertOk();
    }

    #[DataProvider('adminPages')]
    public function test_admin_page_is_forbidden_for_a_customer(string $page): void
    {
        $customer = $this->user('user');
        $movie = $this->movie();

        $this->actingAs($this->user('user'))
            ->get($this->urlFor($page, $customer, $movie))
            ->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admin_page_sends_a_guest_to_login(string $page): void
    {
        $customer = $this->user('user');
        $movie = $this->movie();

        $this->get($this->urlFor($page, $customer, $movie))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_totals_and_links(): void
    {
        $customer = $this->user('user', ['email' => 'kasia@example.com']);
        $movie = $this->movie(['title' => 'Incepcja']);
        $this->loanFor($customer, $movie, 30.5);

        $this->actingAs($this->user('admin'))
            ->get('/admin')
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['movies'] === 1 && $s['users'] === 2 && $s['loans'] === 1
                && $s['activeLoans'] === 1 && $s['revenue'] === 30.5)
            ->assertSee(route('admin.orders'), false)
            ->assertSee(route('admin.users'), false)
            ->assertSee(route('admin.movies'), false)
            ->assertSee(route('admin.settings'), false)
            ->assertSee('kasia@example.com')
            ->assertSee('Incepcja');
    }

    public function test_user_has_loans_and_the_orders_page_lists_them(): void
    {
        $customer = $this->user('user', ['first_name' => 'Kasia']);
        $movie = $this->movie(['title' => 'Incepcja']);
        $loan = $this->loanFor($customer, $movie, 24);

        $this->assertTrue($customer->loans->first()->is($loan));

        $this->actingAs($this->user('admin'))
            ->get('/admin/users/'.$customer->id.'/orders')
            ->assertOk()
            ->assertSee('Kasia')
            ->assertSee('Incepcja')
            ->assertSee('24,00 zł');
    }

    public function test_edit_user_page_prefills_and_saves_with_validation(): void
    {
        $customer = $this->user('user', ['first_name' => 'Kasia', 'email' => 'kasia@example.com']);
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->get('/admin/users/edit/'.$customer->id)
            ->assertOk()
            ->assertSee('value="Kasia"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('action="'.route('admin.updateUser', $customer->id).'"', false);

        $this->from('/admin/users/edit/'.$customer->id)
            ->post(route('admin.updateUser', $customer->id), [
                'first_name' => '', 'last_name' => 'X', 'email' => 'zly-adres', 'address' => 'A',
            ])
            ->assertRedirect('/admin/users/edit/'.$customer->id)
            ->assertSessionHasErrors(['first_name', 'email']);

        $this->post(route('admin.updateUser', $customer->id), [
            'first_name' => 'Katarzyna', 'last_name' => 'Nowa', 'email' => 'kasia@example.com', 'address' => 'ul. Nowa 2',
        ])->assertRedirect(route('admin.users'));

        $this->assertSame('Katarzyna', $customer->fresh()->first_name);
    }

    public function test_edit_movie_page_prefills_and_saves_with_validation(): void
    {
        $movie = $this->movie(['title' => 'Incepcja']);
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->get('/admin/movies/edit/'.$movie->id)
            ->assertOk()
            ->assertSee('value="Incepcja"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('action="'.route('admin.updateMovie', $movie->id).'"', false);

        $valid = [
            'title' => 'Incepcja (wersja reżyserska)', 'description' => 'Nowy opis.', 'director' => 'C. Nolan',
            'release_year' => 2010, 'duration' => 148, 'rate' => 8.8, 'video_path' => 'abc123',
            'price_day' => 14, 'available' => 'dostępny', 'category_id' => $movie->category_id,
        ];

        $this->from('/admin/movies/edit/'.$movie->id)
            ->put(route('admin.updateMovie', $movie->id), ['title' => ''] + $valid)
            ->assertSessionHasErrors('title');

        $this->put(route('admin.updateMovie', $movie->id), $valid)->assertRedirect(route('admin.movies'));
        $this->assertSame('Incepcja (wersja reżyserska)', $movie->fresh()->title);
    }

    public function test_only_an_admin_can_set_a_super_promotion(): void
    {
        $movie = $this->movie(['price_day' => 12]);

        $this->post(route('movies.setSuperPromoPrice', $movie->id), ['super_promo_price' => 1])
            ->assertRedirect(route('login'));
        $this->actingAs($this->user('user'))
            ->post(route('movies.setSuperPromoPrice', $movie->id), ['super_promo_price' => 1])
            ->assertForbidden();
        $this->assertNull($movie->fresh()->super_promo_price);

        $this->actingAs($this->user('admin'))
            ->post(route('movies.setSuperPromoPrice', $movie->id), ['super_promo_price' => 6])
            ->assertRedirect(route('admin.movies'));
        $this->assertEquals(6, $movie->fresh()->super_promo_price);
    }

    public function test_every_route_name_is_unique_so_route_cache_works(): void
    {
        $names = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => $r->getName())->filter();

        $this->assertSame([], $names->duplicates()->values()->all());
    }

    public function test_old_auth_logout_address_redirects_to_logout(): void
    {
        $this->get('/auth/logout')->assertStatus(301)->assertRedirect('/logout');
    }
}
