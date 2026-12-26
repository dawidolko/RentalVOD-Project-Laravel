<?php

namespace Tests\Feature;

use App\Enums\FriendshipStatus;
use App\Enums\StatusLoan;
use App\Models\Friendship;
use App\Models\Loan;
use App\Models\Movie;
use App\Models\Opinion;
use App\Models\PremiumMovie;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Who may read and change what. Customer A is Anna, customer B is Piotr, C is
 * Katarzyna; the first seeded account is the administrator.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $anna;

    private User $piotr;

    private User $katarzyna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['demo.enabled' => false]);
        [$this->admin, $this->anna, $this->piotr, $this->katarzyna] = User::orderBy('id')->take(4)->get()->all();
    }

    private function rent(User $user, int $movie, int $from = 0, int $to = 1, string $status = StatusLoan::WYNAJEM): Loan
    {
        $loan = Loan::forceCreate([
            'user_id' => $user->id, 'price' => 10, 'status' => $status,
            'start' => now()->addDays($from)->toDateString(), 'end' => now()->addDays($to)->toDateString(),
        ]);
        $loan->movies()->attach($movie);

        return $loan;
    }

    public function test_every_admin_route_refuses_guests_and_customers(): void
    {
        $routes = collect(Route::getRoutes())->filter(
            fn ($route) => str_starts_with($route->uri(), 'admin') || $route->getName() === 'movies.setSuperPromoPrice'
        );
        $this->assertGreaterThan(14, $routes->count());

        foreach ($routes as $route) {
            $method = strtolower(collect($route->methods())->reject(fn ($verb) => $verb === 'HEAD')->first());
            $path = '/'.preg_replace('/\{\w+\??\}/', '2', $route->uri());
            $this->app['auth']->forgetGuards();
            $this->{$method}($path)->assertRedirect(route('login'));
            $this->actingAs($this->anna)->{$method}($path)->assertForbidden();
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_signing_out_needs_a_post(): void
    {
        $this->actingAs($this->anna)->get('/logout')->assertNotFound();
        $this->assertAuthenticatedAs($this->anna);
        $this->get('/auth/logout')->assertNotFound();
        $this->assertAuthenticatedAs($this->anna);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_an_unknown_address_reads_the_session_too(): void
    {
        foreach (['GET', 'POST'] as $method) {
            $route = app('router')->getRoutes()->match(Request::create('/no-such-page', $method));
            $this->assertContains('web', $route->gatherMiddleware());
            $this->call($method, '/no-such-page')->assertNotFound();
        }
    }

    public function test_only_the_invited_person_answers_an_invitation(): void
    {
        $invitation = Friendship::create([
            'user_id' => $this->piotr->id, 'friend_id' => $this->katarzyna->id, 'status' => FriendshipStatus::Pending,
        ]);

        foreach ([$this->anna, $this->piotr] as $other) {
            $this->actingAs($other)->post(route('friends.acceptRequest', $invitation->id))->assertNotFound();
            $this->actingAs($other)->post(route('friends.declineRequest', $invitation->id))->assertNotFound();
        }
        $this->assertSame(FriendshipStatus::Pending->value, $invitation->fresh()->getRawOriginal('status'));

        $this->actingAs($this->katarzyna)->post(route('friends.acceptRequest', $invitation->id))->assertSessionHas('success');
        $this->assertSame(FriendshipStatus::Accepted->value, $invitation->fresh()->getRawOriginal('status'));
        $this->post(route('friends.declineRequest', $invitation->id))->assertNotFound();
    }

    public function test_an_invitation_never_tells_who_has_an_account(): void
    {
        $sentence = 'Jeśli ta osoba ma konto, dostanie zaproszenie.';
        $this->actingAs($this->anna)->from('/profile');
        Friendship::create(['user_id' => $this->piotr->id, 'friend_id' => $this->anna->id, 'status' => FriendshipStatus::Accepted]);
        $free = User::where('role_id', 2)->whereNotIn('id', [$this->anna->id, $this->piotr->id])->firstOrFail();

        foreach (['nobody@example.net', $this->admin->email, $this->anna->email, $this->piotr->email, $free->email, $free->email] as $address) {
            $this->post(route('friends.sendRequest'), ['email' => $address])
                ->assertRedirect('/profile')->assertSessionHasNoErrors()->assertSessionMissing('error')->assertSessionHas('success', $sentence);
        }

        $this->assertDatabaseMissing('friendships', ['friend_id' => $this->admin->id]);
        $this->assertDatabaseMissing('friendships', ['user_id' => $this->anna->id, 'friend_id' => $this->anna->id]);
        $this->assertSame(1, Friendship::where('friend_id', $free->id)->where('status', FriendshipStatus::Pending)->count());
        $this->getJson('/search-users?q=piotr')->assertNotFound();
    }

    public function test_a_person_who_has_not_agreed_is_only_the_address_that_was_typed(): void
    {
        $free = User::where('role_id', 2)->whereNotIn('id', [$this->anna->id, $this->piotr->id])->firstOrFail();
        $free->forceFill(['first_name' => 'Nieznajoma', 'last_name' => 'Osoba', 'avatar' => 'storage/avatars/private.webp'])->save();
        $this->actingAs($this->anna);
        $this->post(route('friends.sendRequest'), ['email' => $free->email]);
        $this->post(route('friends.sendRequest'), ['email' => 'nobody@example.net']);

        $page = $this->get('/profile')->assertOk()->assertSee($free->email)->assertSee('nobody@example.net')
            ->assertDontSee('Nieznajoma')->assertDontSee('private.webp');
        $this->assertSame(2, substr_count($page->getContent(), 'rv-avatar--neutral'), 'both addresses look the same');

        Friendship::where('friend_id', $free->id)->update(['status' => FriendshipStatus::Accepted]);
        $page = $this->get('/profile')->assertSee('Nieznajoma')->assertSee('private.webp');
        $this->assertSame(1, substr_count($page->getContent(), 'rv-avatar--neutral'), 'a friend is no longer waiting');
    }

    public function test_a_film_plays_only_during_the_customers_own_rental(): void
    {
        $this->rent($this->piotr, 10);
        $this->rent($this->anna, 11, -5, -2);
        $this->rent($this->anna, 12, 2, 3);
        $this->rent($this->anna, 13, 0, 2, StatusLoan::ZWROCONE);
        $this->rent($this->anna, 14);
        $this->actingAs($this->anna)->from('/profile');

        foreach ([10, 11, 12, 13] as $movie) {
            $this->get(route('loans.show', $movie))->assertRedirect('/profile')->assertSessionHas('error');
        }
        $this->get(route('loans.show', 14))->assertOk();
    }

    public function test_premium_needs_the_customers_own_rental(): void
    {
        $this->actingAs($this->anna)->from('/profile');
        $this->post(route('user.upgradeToPremium', 10), ['payment' => 'card'])->assertSessionHas('error');
        $this->assertDatabaseMissing('premium_movies', ['user_id' => $this->anna->id, 'movie_id' => 10]);

        PremiumMovie::create(['user_id' => $this->anna->id, 'movie_id' => 10]);
        PremiumMovie::create(['user_id' => $this->piotr->id, 'movie_id' => 11]);
        $this->rent($this->anna, 11);
        $this->get(route('loans.premium', 10))->assertRedirect('/profile')->assertSessionHas('error');
        $this->get(route('loans.premium', 11))->assertRedirect('/profile')->assertSessionHas('error');
        $this->rent($this->anna, 10);
        $this->get(route('loans.premium', 10))->assertOk();
    }

    public function test_premium_is_paid_for_once(): void
    {
        $this->rent($this->anna, 10);
        $this->anna->loyaltyPoints()->updateOrCreate([], ['points' => 120]);
        $this->actingAs($this->anna->fresh())->from('/profile');
        $this->post(route('user.upgradeToPremium', 10))->assertSessionHas('success');
        $this->post(route('user.upgradeToPremium', 10));

        $this->assertSame(70, (int) $this->anna->fresh()->loyaltyPoints->points);
        $this->assertSame(1, PremiumMovie::where('user_id', $this->anna->id)->where('movie_id', 10)->count());
    }

    public function test_the_cart_takes_only_available_films_and_honest_dates(): void
    {
        Movie::whereKey(10)->update(['available' => 'niedostępny']);
        $this->actingAs($this->anna)->from('/cart');
        $this->post(route('cart.add', 10))->assertSessionHas('error');
        $this->assertSame([], session('cart', []));

        $this->post(route('cart.add', 11));
        $day = fn (int $offset) => now()->addDays($offset)->toDateString();
        foreach ([[$day(-3), $day(0)], [$day(0), $day(14)], ['tomorrow', 'next year'], [$day(2), $day(1)]] as [$start, $end]) {
            $this->post(route('cart.update', 11), ['start' => $start, 'end' => $end])->assertSessionHasErrors();
        }
        $this->post(route('cart.update', 11), ['start' => $day(0), 'end' => $day(13)])->assertSessionHasNoErrors();

        Movie::whereKey(11)->update(['available' => 'niedostępny']);
        $loans = Loan::count();
        $this->post(route('checkout'))->assertSessionHas('error');
        $this->assertSame($loans, Loan::count());
    }

    public function test_card_numbers_never_leave_the_browser(): void
    {
        $this->rent($this->anna, 10);
        $this->actingAs($this->anna)->post(route('cart.add', 11));

        foreach (['/cart', '/profile'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringContainsString('cc-number', $html);
            $this->assertDoesNotMatchRegularExpression('/name="(cardNumber|cvv|expiryDate)"/', $html);
        }
    }

    public function test_role_and_id_cannot_be_mass_assigned(): void
    {
        $this->post('/register', [
            'first_name' => 'Ola', 'last_name' => 'Testowa', 'email' => 'ola@example.com', 'address' => 'ul. Testowa 1',
            'password' => 'Haslo12345&', 'password_confirmation' => 'Haslo12345&', 'role_id' => 1, 'id' => 900,
        ])->assertRedirect(route('home'));
        $user = User::where('email', 'ola@example.com')->firstOrFail();
        $this->assertSame([2, false], [(int) $user->role_id, $user->id === 900]);
        $this->assertTrue(Hash::check('Haslo12345&', $user->password));

        $this->put(route('user.update'), ['address' => 'Nowa 2', 'role_id' => 1, 'email' => 'x@example.com']);
        $this->assertSame([2, 'ola@example.com'], [(int) $user->fresh()->role_id, $user->fresh()->email]);
        $this->assertFalse((new User)->isFillable('role_id') || (new User)->isFillable('id'));
    }

    public function test_an_administrator_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin)->from('/admin/users');
        $this->delete(route('admin.deleteUser', $this->admin->id))->assertSessionHas('error');
        $this->post(route('admin.updateUser', $this->admin->id), [
            'first_name' => 'Jan', 'last_name' => 'Kowalski', 'email' => $this->admin->email, 'address' => 'x',
        ])->assertSessionHas('error');

        $this->assertSame(1, (int) $this->admin->fresh()->role_id);
    }

    public function test_an_avatar_is_a_real_picture_of_a_sensible_size(): void
    {
        Storage::fake('public');
        $this->actingAs($this->anna)->from('/settings');
        $svg = UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;');
        foreach ([$svg, $php, UploadedFile::fake()->image('big.png', 5000, 20)] as $file) {
            $this->put(route('user.update_avatar'), ['avatar' => $file])->assertSessionHasErrors('avatar');
        }
        $this->put(route('user.update_avatar'), ['avatar' => UploadedFile::fake()->image('../../evil.php.png', 60, 60)])->assertSessionHasNoErrors();
        $first = substr($this->anna->fresh()->avatar, strlen('storage/'));
        $this->assertMatchesRegularExpression('#^avatars/\w{40}\.png$#', $first);

        $this->put(route('user.update_avatar'), ['avatar' => UploadedFile::fake()->image('b.png', 60, 60)]);
        Storage::disk('public')->assertMissing($first);
        $this->assertCount(1, Storage::disk('public')->files('avatars'));
    }

    public function test_the_film_address_is_only_a_youtube_id(): void
    {
        $movie = Movie::findOrFail(1);
        $data = ['title' => 'A', 'description' => 'B', 'category_id' => 1, 'director' => 'C', 'release_year' => 2000,
            'duration' => 90, 'rate' => 5, 'price_day' => 5, 'available' => 'dostępny'];
        $this->actingAs($this->admin)->from('/admin/movies');
        foreach (['../../evil', 'https://evil.example', 'x"onload="1'] as $path) {
            $this->put(route('admin.updateMovie', $movie->id), $data + ['video_path' => $path])->assertSessionHasErrors('video_path');
        }
        $this->put(route('admin.updateMovie', $movie->id), $data + ['video_path' => 'YoHD9XEInc0'])->assertSessionHasNoErrors();
    }

    public function test_text_from_people_is_never_put_into_a_script(): void
    {
        $evil = "Ola');alert(1);//</script><img src=x onerror=alert(1)>";
        User::whereKey($this->anna->id)->update(['first_name' => $evil]);
        Movie::whereKey(1)->update(['title' => $evil]);
        Opinion::where('movie_id', 1)->delete();
        Opinion::forceCreate(['movie_id' => 1, 'user_id' => $this->anna->id, 'content' => $evil]);

        $this->actingAs($this->admin);
        foreach (['/movie/1', '/', '/admin/users', '/admin/movies', '/admin/movies/edit/1', '/admin/orders', '/admin/users/2/orders'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString('<img src=x', $html, $page);
            $this->assertDoesNotMatchRegularExpression('/\son\w+="[^"]*Ola/', $html, $page);
        }
    }

    public function test_a_new_password_ends_the_other_sessions(): void
    {
        $this->post('/auth/login', ['email' => $this->anna->email, 'password' => 'password12345&A'])->assertRedirect();
        $this->get('/profile')->assertOk();
        User::whereKey($this->anna->id)->update(['password' => Hash::make('Inne12345&A')]);
        $this->app['auth']->forgetGuards();
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_changing_the_password_keeps_this_session_and_forgets_the_remembered_ones(): void
    {
        $this->post('/auth/login', ['email' => $this->anna->email, 'password' => 'password12345&A', 'remember' => 1]);
        $token = $this->anna->fresh()->remember_token;
        $id = session()->getId();
        $this->put(route('user.change_password'), [
            'current_password' => 'password12345&A', 'new_password' => 'Inne12345&A', 'new_password_confirmation' => 'Inne12345&A',
        ])->assertSessionHas('success');

        $this->app['auth']->forgetGuards();
        $this->get('/profile')->assertOk();
        $this->assertNotSame($token, $this->anna->fresh()->remember_token);
        $this->assertNotSame($id, session()->getId());
    }

    public function test_signing_in_gives_a_new_session_and_returns_only_inside_the_site(): void
    {
        $this->get('/auth/login?redirect=https://evil.example');
        $id = session()->getId();
        $this->post('/auth/login', ['email' => $this->anna->email, 'password' => 'password12345&A', 'redirect' => 'https://evil.example'])
            ->assertRedirect(route('home'));
        $this->assertNotSame($id, session()->getId());
    }

    public function test_registration_and_password_changes_are_limited(): void
    {
        foreach (range(1, 6) as $try) {
            $this->post('/register', []);
        }
        $this->post('/register', [])->assertTooManyRequests();

        $this->actingAs($this->anna);
        foreach (range(1, 6) as $try) {
            $this->put(route('user.change_password'), ['current_password' => 'x']);
        }
        $this->put(route('user.change_password'), ['current_password' => 'x'])->assertTooManyRequests();
    }

    public function test_odd_input_gives_an_answer_and_not_an_error(): void
    {
        foreach (['/search?query[]=a', '/search', '/movies?species[]=a', '/movies?category[]=1', '/movies?price_min[]=1&price_max[]=2', '/movies?price_min=a&price_max=b', '/movies?sort_by[]=x', '/movies?page[]=2', '/movies?length[]=short&decade[]=1920', '/movies?length=x&decade=19200'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->anna)->post(route('movies.recommend', 99999), ['friend_id' => $this->piotr->id])->assertNotFound();
        $this->post(route('opinions.store'), ['movie_id' => 2, 'content' => str_repeat('a', 1001)])->assertSessionHasErrors('content');
        $this->actingAs($this->admin)->post(route('admin.updateRule'), ['rate' => '1e1', 'recommendations_count' => '1e2'])->assertSessionHasErrors();
        $this->get('/admin/settings')->assertOk();
    }

    public function test_every_answer_carries_the_security_headers(): void
    {
        foreach (['/', '/auth/login', '/nope'] as $page) {
            $response = $this->get($page);
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
        }
        $this->actingAs($this->anna)->get('/profile')->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', $this->get('/profile')->headers->get('Cache-Control'));
    }

    public function test_an_error_says_nothing_about_the_inside(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_boom', fn () => throw new \RuntimeException('secret-detail /var/www'));

        $this->get('/_boom')->assertStatus(500)->assertDontSee('secret-detail')->assertDontSee('RuntimeException');
    }
}
