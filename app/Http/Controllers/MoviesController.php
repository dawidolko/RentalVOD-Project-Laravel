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

        if (is_numeric($min) && is_numeric($max)) {
            $query->whereBetween('price_day', [(float) $min, (float) $max]);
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

        $movies = $query->paginate(6)->withQueryString();

        $promotionsEnabled = $this->movieService->arePromotionsEnabled();

        return view('movies.index', compact('movies', 'promotionsEnabled'));
    }

    public function show($id)
    {
        $movie = Movie::with(['category', 'opinions.user'])->where('id', $id)->firstOrFail();

        return view('movies.show', [
            'movie' => $movie,
            'moviePrice' => $this->movieService->priceFor($movie),
            'promotionsEnabled' => $this->movieService->arePromotionsEnabled(),
        ]);
    }

    public function search(Request $request)
    {
        $query = str_replace(['%', '_', '\\'], '', mb_substr((string) $request->query('query'), 0, 100));
        $movies = Movie::with('category')
                    ->where('available', 'dostępny')
                    ->where(function($queryBuilder) use ($query) {
                        $queryBuilder->where('title', 'LIKE', '%' . $query . '%')
                                        ->orWhere('director', 'LIKE', '%' . $query . '%')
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
        abort_unless(Storage::disk('public')->exists((string) $movie->img_path), 404);

        return Storage::disk('public')->response($movie->img_path);
    }
}
