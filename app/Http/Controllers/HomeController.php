<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Services\MovieService;
use App\Services\RecommendationService;

class HomeController extends Controller
{
    protected $movieService;
    protected $recommendationService;

    public function __construct(MovieService $movieService, RecommendationService $recommendationService)
    {
        $this->movieService = $movieService;
        $this->recommendationService = $recommendationService;
    }

    public function index()
    {
        $this->movieService->updatePrices();
    
        $movies = Movie::where('available', 'dostępny')
                       ->inRandomOrder()
                       ->limit(6)
                       ->with('category')
                       ->get();
    
        foreach ($movies as $movie) {
            $movie->promo_price = $this->movieService->calculatePromoPrice($movie->price_day);
        }
    
        $topMovies = Movie::select('movies.id', 'movies.title', 'movies.img_path', 'movies.available', 'movies.description', 'movies.category_id', 'movies.director', 'movies.release_year', 'movies.duration', 'movies.rate', 'movies.video_path', 'movies.price_day', \DB::raw('count(loan_movie.id) as loans_count'))
            ->join('loan_movie', 'loan_movie.movie_id', '=', 'movies.id')
            ->groupBy('movies.id', 'movies.title', 'movies.img_path', 'movies.available', 'movies.description', 'movies.category_id', 'movies.director', 'movies.release_year', 'movies.duration', 'movies.rate', 'movies.video_path', 'movies.price_day')
            ->orderByDesc('loans_count')
            ->limit(10)
            ->get();
    
        foreach ($topMovies as $movie) {
            $movie->promo_price = $this->movieService->calculatePromoPrice($movie->price_day);
        }

        $topRecommendedMovies = $this->recommendationService->getTopRecommendedMovies();
        $promotionsEnabled = $this->movieService->arePromotionsEnabled();
    
        return view('home', compact('movies', 'topMovies', 'topRecommendedMovies', 'promotionsEnabled'));
    }

    public function regulamin()
    {
        return view('regulamin'); 
    }

    /**
     * XML sitemap listing the publicly indexable pages and every movie.
     *
     * The home page and the catalogue change whenever a film does, so they
     * carry the newest film date; the terms page carries the date its view
     * was last edited.
     */
    public function sitemap()
    {
        /* A film page changes when the film does or when an opinion is added,
           so its date is the later of the two. */
        $movies = Movie::select('id', 'updated_at')
            ->withMax('opinions', 'created_at')
            ->get()
            ->each(function ($movie) {
                $opinion = $movie->opinions_max_created_at
                    ? \Illuminate\Support\Carbon::parse($movie->opinions_max_created_at)
                    : null;
                $movie->lastmod = collect([$movie->updated_at, $opinion])->filter()->max();
            });
        $catalogueUpdated = $movies->max('lastmod');
        $termsUpdated = \Illuminate\Support\Carbon::createFromTimestamp(
            filemtime(resource_path('views/regulamin.blade.php'))
        );

        return response()
            ->view('sitemap.index', compact('movies', 'catalogueUpdated', 'termsUpdated'))
            ->header('Content-Type', 'application/xml');
    }

    /**
     * robots.txt, served by the app so the Sitemap line carries the full URL
     * of this deployment. A static file could only hold a relative path,
     * which crawlers are not required to resolve.
     */
    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            '# Private and transactional areas carry no search value.',
            ...array_map(fn ($path) => 'Disallow: ' . $path, [
                '/admin', '/cart', '/checkout', '/profile', '/settings', '/loans',
                '/auth', '/register', '/search', '/search-users',
            ]),
            '',
            'Sitemap: ' . route('sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
