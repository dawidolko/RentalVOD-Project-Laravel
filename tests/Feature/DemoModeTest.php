<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The public demo: what a visitor can do, and what is refused
 * (config/demo.php, App\Http\Middleware\DemoMode).
 */
class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['demo.enabled' => true]);
    }

    private function customer(): User
    {
        return User::where('email', config('demo.account'))->firstOrFail();
    }

    public function test_every_page_says_it_is_a_demo_and_stays_out_of_search(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(__('demo_notice'))
            ->assertSee('content="noindex, nofollow"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        config(['demo.index' => true]);
        $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertSee('content="index, follow"', false);
    }

    public function test_sample_opinions_are_named_as_samples_and_not_given_to_search_engines(): void
    {
        $film = Movie::whereHas('opinions')->firstOrFail();
        $this->get(route('movies.show', $film->id))->assertOk()->assertSee('opinie są przykładowe')->assertDontSee('"review"', false);

        config(['demo.enabled' => false]);
        $this->get(route('movies.show', $film->id))->assertOk()->assertDontSee('opinie są przykładowe')->assertSee('"review"', false);
    }

    public function test_one_click_signs_in_the_sample_customer(): void
    {
        $this->get(route('login'))->assertSee(__('demo_login_button'));
        $this->post(route('demo.login'))->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($this->customer());
        $this->assertSame(2, (int) $this->customer()->role_id);
    }

    public function test_one_click_never_signs_in_an_administrator(): void
    {
        config(['demo.account' => User::where('role_id', 1)->value('email')]);

        $this->post(route('demo.login'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_nobody_can_register(): void
    {
        $this->get('/register')->assertRedirect(route('login'));
        $before = User::count();
        $this->post('/register', [
            'first_name' => 'Ola', 'last_name' => 'Testowa', 'email' => 'ola@example.com', 'address' => 'ul. Testowa 1',
            'password' => 'Haslo12345&', 'password_confirmation' => 'Haslo12345&',
        ])->assertRedirect(route('login'));

        $this->assertSame($before, User::count());
    }

    /** @return array<string, array{string, string, array<string, mixed>}> */
    public static function refusedForCustomers(): array
    {
        return [
            'address' => ['put', 'user.update', ['address' => 'visitor text']],
            'password' => ['put', 'user.change_password', ['current_password' => 'x', 'new_password' => 'y']],
            'avatar' => ['put', 'user.update_avatar', []],
            'opinion' => ['post', 'opinions.store', ['movie_id' => 2, 'content' => 'visitor text']],
        ];
    }

    #[DataProvider('refusedForCustomers')]
    public function test_nothing_a_visitor_types_is_kept(string $method, string $route, array $data): void
    {
        if ($route === 'user.update_avatar') {
            $data['avatar'] = UploadedFile::fake()->create('a.png', 10, 'image/png');
        }
        $this->actingAs($this->customer())->from('/profile')->{$method}(route($route), $data)
            ->assertRedirect('/profile')->assertSessionHas('demo_refused');

        $this->assertDatabaseMissing('users', ['address' => 'visitor text']);
        $this->assertDatabaseMissing('opinions', ['content' => 'visitor text']);
        $this->get('/profile')->assertSee(__('demo_refused'));
    }

    public function test_the_administrator_can_look_but_not_change(): void
    {
        $admin = User::where('role_id', 1)->firstOrFail();
        $movies = Movie::count();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->from('/admin/movies')->delete(route('admin.deleteMovie', 1))->assertSessionHas('demo_refused');
        $this->from('/admin/settings')->post(route('admin.togglePromotions'))->assertSessionHas('demo_refused');

        $this->assertSame($movies, Movie::count());
    }

    public function test_a_film_is_rented_without_card_data(): void
    {
        $this->actingAs($this->customer());
        $this->post(route('cart.add', 1))->assertRedirect(route('cart.show'));
        $this->get('/cart')->assertOk()->assertDontSee('cardNumber')->assertSee(__('demo_payment'));
        $this->post(route('cart.update', 1), ['start' => now()->toDateString(), 'end' => now()->addDay()->toDateString()]);
        $loans = $this->customer()->loans()->count();
        $this->post(route('checkout'))->assertRedirect(route('user.profile'));

        $this->assertSame($loans + 1, $this->customer()->loans()->count());
        $this->get('/profile')->assertOk()->assertDontSee('cardNumber')->assertDontSee('name="content"', false);
        $this->from('/profile')->post(route('user.upgradeToPremium', 1))->assertSessionHas('success');
    }

    public function test_sign_in_is_limited(): void
    {
        foreach (range(1, 5) as $try) {
            $this->from('/auth/login')->post('/auth/login', ['email' => 'a@example.com', 'password' => 'Haslo12345&']);
        }
        $this->from('/auth/login')->post('/auth/login', ['email' => 'a@example.com', 'password' => 'Haslo12345&'])
            ->assertRedirect('/auth/login')
            ->assertSessionHasErrors(['email' => __('login_throttled')]);
    }

    public function test_search_ignores_the_case_of_polish_letters(): void
    {
        $this->assertSame(1, DB::table('movies')->where('title', 'LIKE', '%ZŁODZIEJ%')->count());
        $this->assertSame(1, (int) DB::scalar("select 'Żółw' like 'ż_łw'"));
        $this->assertSame(0, (int) DB::scalar("select 'Żółw' like 'żół'"));
    }
}
