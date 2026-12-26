<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Services\MovieService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MoviesController extends Controller
{
    protected $movieService;

    public function __construct(MovieService $movieService)
    {
        $this->movieService = $movieService;
    }

    public function index(Request $request)
    {
        $query = Movie::with('category');
        [$species, $category, $min, $max] = array_map(
            fn ($key) => filled($request->query($key)) ? $request->query($key) : null, ['species', 'category', 'price_min', 'price_max']
        );

        if ($species !== null) {
            $query->whereRelation('category', 'species', '=', $species);
        }

        if ($category !== null) {
            $query->where('category_id', (int) $category);
        }

        $query->ofLength($request->query('length'))->ofDecade($request->query('decade'));

        $dearest = $this->dearest();
        if ((is_numeric($min) && $min > 0) || (is_numeric($max) && $max < $dearest)) {
            $query->whereKey($this->pricedBetween((float) $min, is_numeric($max) ? (float) $max : $dearest));
        }

        switch ($request->query('sort_by')) {
            case 'release1':
                $query->orderBy('release_year', 'asc');
                break;
            case 'release2':
                $query->orderBy('release_year', 'desc');
                break;
            case 'rate1':
                $query->orderBy('rate', 'asc');
                break;
            case 'rate2':
                $query->orderBy('rate', 'desc');
                break;
            case 'length1':
                $query->orderBy('duration', 'desc');
                break;
            case 'length2':
                $query->orderBy('duration', 'asc');
                break;
        }

        return view('movies.index', [
            'movies' => $query->paginate(12)->withQueryString(),
            'promotionsEnabled' => $this->movieService->arePromotionsEnabled(),
            'dearest' => $dearest,
            'decades' => Movie::pluck('release_year')->map(fn ($year) => intdiv((int) $year, 10) * 10)->unique()->sort()->values(),
        ]);
    }

    /** The end of the price scale: the highest price in the catalogue, rounded up to a whole amount. */
    private function dearest(): int
    {
        return max(1, (int) ceil((float) Movie::max('price_day')));
    }

    /**
     * Films whose price today, the one on the card, lies between the two amounts.
     *
     * @return array<int, int>
     */
    private function pricedBetween(float $min, float $max): array
    {
        return Movie::get(['id', 'price_day', 'old_price', 'super_promo_price'])
            ->filter(fn (Movie $movie) => ($price = $this->movieService->priceFor($movie)->price) >= $min && $price <= $max)
            ->modelKeys();
    }

    public function show($id)
    {
        $movie = Movie::with(['category', 'opinions.user'])->where('id', $id)->firstOrFail();

        return view('movies.show', [
            'movie' => $movie,
            'moviePrice' => $this->movieService->priceFor($movie),
            'promotionsEnabled' => $this->movieService->arePromotionsEnabled(),
            'similar' => $this->similar($movie),
        ]);
    }

    /** Three more films: the same genre first, then the ones nearest in time. */
    private function similar(Movie $movie)
    {
        return Movie::with('category')->whereKeyNot($movie->id)
            ->orderByRaw('case when category_id = ? then 0 else 1 end', [$movie->category_id])
            ->orderByRaw('abs(release_year - ?)', [$movie->release_year])
            ->orderBy('id')->limit(3)->get();
    }

    public function search(Request $request)
    {
        $phrase = $request->query('query');
        $query = str_replace(['%', '_', '\\'], '', mb_substr(is_string($phrase) ? $phrase : '', 0, 100));
        if (trim($query) === '') {
            return $this->index($request);
        }
        $movies = Movie::with('category')
                    ->where(function($queryBuilder) use ($query) {
                        $queryBuilder->where('title', 'LIKE', '%' . $query . '%')
                                        ->orWhere('original_title', 'LIKE', '%' . $query . '%')
                                        ->orWhere('director', 'LIKE', '%' . $query . '%')
                                        ->orWhere('starring', 'LIKE', '%' . $query . '%')
                                        ->orWhere('description', 'LIKE', '%' . $query . '%')
                                        ->orWhereHas('category', function($queryBuilder) use ($query) {
                                            $queryBuilder->where('species', 'LIKE', '%' . $query . '%');
                                        });
                    })
                    ->paginate(12)
                    ->withQueryString();

        // The shared movies.index view reads $promotionsEnabled, so it must be
        // provided here too - previously only index() supplied it, which made
        // the search results page fail on an undefined variable.
        $promotionsEnabled = $this->movieService->arePromotionsEnabled();

        return view('movies.index', compact('movies', 'promotionsEnabled'));
    }

    public function image($id)
    {
        $movie = Movie::findOrFail($id);
        if (! $movie->img_path && $movie->media()) {
            return redirect($movie->pictureUrl());
        }
        abort_unless($movie->img_path && Storage::disk('public')->exists((string) $movie->img_path), 404);

        return Storage::disk('public')->response($movie->img_path);
    }
}
