<?php

namespace App\Providers;

use App\Models\Category;
use App\Support\SqliteConnector;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.sqlite', SqliteConnector::class);

        /*
         * Laravel turns every error level on, whatever php.ini says, and OPcache reports the old syntax of the
         * hoa packages straight to the log, past Laravel's own handler. Outside debugging those notices only fill it.
         */
        if (! config('app.debug')) {
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        }
    }

    public function boot(): void
    {
        /*
         * Asset URLs are built from APP_URL, not from the request header.
         *
         * In the container nginx listens on port 80 and 8000/8001 are only Docker
         * mappings, so PHP sees "localhost" without a port and `asset()` generated
         * links to http://localhost/css/..., which lead nowhere. The result: the page
         * loaded without any styles.
         */
        if ($url = config('app.url')) {
            URL::forceRootUrl($url);

            if (str_starts_with($url, 'https://')) {
                URL::forceScheme('https');
            }
        }
        $this->app->afterResolving(EncryptCookies::class, function ($middleware) {
            $middleware->disableFor('laravel_session');
            $middleware->disableFor('XSRF-TOKEN');
        });

        Gate::define('is-admin', function ($user) {
            return $user->role_id == 1;
        });

        /* Five tries a minute for one account and twenty for one address; the form says so instead of a bare 429 page. */
        RateLimiter::for('login', function (Request $request) {
            $refuse = fn () => back()->withErrors(['email' => __('login_throttled')])->onlyInput('email');

            return [
                Limit::perMinute(5)->by('login:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip())->response($refuse),
                Limit::perMinute(20)->by('login:'.$request->ip())->response($refuse),
            ];
        });

        // Every view and partial gets the categories, but they are read once
        // per request: the composer runs for each partial (13 times on the
        // profile page), so it used to query once per partial.
        view()->composer('*', function ($view) {
            $attributes = request()->attributes;
            if (! $attributes->has('rv.categories')) {
                $attributes->set('rv.categories', Category::all());
            }
            $view->with('categories', $attributes->get('rv.categories'));
        });
    }
}
