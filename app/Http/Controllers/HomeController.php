<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Services\MovieService;
use App\Services\RecommendationService;
use App\Support\FilmMedia;
use Illuminate\Support\Collection;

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
        $topMovies = Movie::with('category')->has('loans')->withCount('loans')
            ->orderByDesc('loans_count')->orderBy('id')->limit(10)->get();

        $movies = Movie::where('available', 'dostępny')
            ->whereKeyNot($topMovies->first()?->id)
            ->inRandomOrder()
            ->limit(6)
            ->with('category')
            ->get();

        return view('home', [
            'movies' => $movies,
            'topMovies' => $topMovies,
            'topRecommendedMovies' => $this->recommendationService->getTopRecommendedMovies(),
            'promotionsEnabled' => $this->movieService->arePromotionsEnabled(),
            'genreMovies' => $this->genreMovies(),
            'lengths' => $this->lengths(),
            'decades' => $this->decades(),
        ]);
    }

    /** One film with a picture for the tile of each genre, the best rated one: category id => film. */
    private function genreMovies(): Collection
    {
        return Movie::whereNotNull('media')->orderBy('rate')->orderByDesc('id')
            ->get(['id', 'title', 'category_id', 'media', 'img_path'])
            ->keyBy('category_id');
    }

    /** @return array<string, array{count: int, films: Collection}> how many films of each length, and three to look at */
    private function lengths(): array
    {
        return array_filter(array_map(fn (string $length) => [
            'count' => Movie::ofLength($length)->count(),
            'films' => Movie::ofLength($length)->with('category')->orderByRaw("available = 'dostępny' desc")->orderByDesc('rate')->orderBy('id')->limit(3)->get(),
        ], array_combine($keys = array_keys(Movie::LENGTHS), $keys)), fn (array $group) => $group['count'] > 0);
    }

    /** @return Collection<int, int> first year of a decade => how many films */
    private function decades(): Collection
    {
        return Movie::pluck('release_year')->countBy(fn ($year) => intdiv((int) $year, 10) * 10)->sortKeys();
    }

    /** Who made the pictures and the recordings, and under which licence. */
    public function credits()
    {
        return view('credits', ['films' => collect(FilmMedia::films())->sortBy('year')]);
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
        $creditsUpdated = \Illuminate\Support\Carbon::createFromTimestamp(filemtime(database_path('data/films.json')));
        $termsUpdated = \Illuminate\Support\Carbon::createFromTimestamp(
            filemtime(resource_path('views/regulamin.blade.php'))
        );

        return response()
            ->view('sitemap.index', compact('movies', 'catalogueUpdated', 'termsUpdated', 'creditsUpdated'))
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
                '/auth', '/register', '/search',
            ]),
            '',
            'Sitemap: ' . route('sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
