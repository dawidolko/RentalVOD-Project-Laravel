<?php

namespace App\Http\Controllers;

use App\Enums\StatusLoan;
use App\Http\Requests\UpdateMovieRequest;
use App\Http\Requests\AddMovieRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\AddCategoryRequest;
use App\Http\Requests\UpdateRuleRequest;
use App\Http\Requests\SetSuperPromoPriceRequest;
use App\Models\User;
use App\Models\Movie;
use App\Models\Loan;
use App\Models\Category;
use App\Services\MovieService;
use App\Services\RecommendationService;
use Gate;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    protected $recommendationService;
    protected $movieService;

    public function __construct(RecommendationService $recommendationService, MovieService $movieService)
    {
        $this->recommendationService = $recommendationService;
        $this->movieService = $movieService;
    }

    public function settings()
    {
        $currentRule = $this->recommendationService->getRule();
        list($currentRate, $currentRecommendationsCount) = $this->recommendationService->parseRule($currentRule);
        $promotionsEnabled = $this->movieService->arePromotionsEnabled();

        return view('admin.settings', compact('currentRate', 'currentRecommendationsCount', 'promotionsEnabled'));
    }

    public function updateRule(UpdateRuleRequest $request)
    {
        $rate = $request->input('rate');
        $recommendationsCount = $request->input('recommendations_count');
        $this->recommendationService->setRule($rate, $recommendationsCount);

        return back()->with('success', 'Zasada rekomendacji została zaktualizowana.');
    }

    public function togglePromotions()
    {
        $this->movieService->togglePromotions();

        return back()->with('success', 'Promocje zostały zaktualizowane.');
    }

    /**
     * Admin dashboard: catalogue, user and order totals, the promotions
     * switch state, links to every admin section and the newest orders.
     */
    public function index()
    {
        $stats = [
            'movies' => Movie::count(),
            'availableMovies' => Movie::where('available', 'dostępny')->count(),
            'users' => User::count(),
            'loans' => Loan::count(),
            'activeLoans' => Loan::where('status', StatusLoan::WYNAJEM)->count(),
            'revenue' => (float) Loan::sum('price'),
        ];
        $promotionsEnabled = $this->movieService->arePromotionsEnabled();
        $latestLoans = Loan::with(['user', 'movies'])->orderByDesc('id')->take(5)->get();

        return view('admin.index', compact('stats', 'promotionsEnabled', 'latestLoans'));
    }

    /**
     * Full-page edit form for one film; saves through updateMovie().
     */
    public function editMovie($id)
    {
        $movie = Movie::with('category')->findOrFail($id);
        $moviePrice = $this->movieService->priceFor($movie);

        return view('admin.editMovie', compact('movie', 'moviePrice'));
    }

    public function users() {
        $users = User::paginate(10);
        return view('admin.editUsers', compact('users'));
    }

    public function movies()
    {
        $movies = Movie::with('category')->paginate(10);

        return view('admin.editMovies', compact('movies'));
    }

    public function updateMovie(UpdateMovieRequest $request, $id, Movie $movie)
    {
        Gate::authorize('update', $movie);

        $movie = Movie::findOrFail($id);
        $data = ['video_path' => $request->validated('video_path') ?? ''] + $request->validated();

        if ($request->hasFile('img_path')) {
            $previous = $movie->hasOwnPicture() ? $movie->img_path : null;
            $data['img_path'] = $request->file('img_path')->store('img', 'public');
            if ($previous) {
                Storage::disk('public')->delete($previous);
            }
        }

        $movie->update($data);

        return redirect()->route('admin.movies')->with('success', 'Film został zaktualizowany.');
    }    
    
    public function addMovie(AddMovieRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('img_path')) {
            $data['img_path'] = $request->file('img_path')->store('img', 'public');
        } else {
            $data['img_path'] = 'img/default.jpg';
        }

        Movie::create($data);

        return redirect()->route('admin.movies')->with('success', 'Film został dodany pomyślnie.');
    }

    public function deleteMovie($id, Movie $movie)
    {
        Gate::authorize('delete', $movie);

        Movie::destroy($id);
        return redirect()->route('admin.movies')->with('success', 'Film został usunięty.');
    }

    public function editUser($id) {
        $user = User::findOrFail($id);
        return view('admin.editUser', compact('user'));
    }

    public function updateUser(UpdateUserRequest $request, $id, User $user) {
        Gate::authorize('update', $user);
        $validatedData = $request->validated();
        $user = User::findOrFail($id);
        if ($user->is($request->user()) && ! $request->has('admin')) {
            return back()->with('error', 'Nie możesz odebrać uprawnień administratora własnemu kontu.');
        }
        $user->fill($validatedData);
        $user->role_id = $request->has('admin') ? 1 : 2;
        $user->save();

        return redirect()->route('admin.users')->with('success', 'Dane użytkownika zostały zaktualizowane.');
    }

    public function deleteUser($id, User $user) {
        Gate::authorize('delete', $user);

        if ((int) $id === auth()->id()) {
            return redirect()->route('admin.users')->with('error', 'Nie możesz usunąć konta, na którym jesteś zalogowany.');
        }

        try {
            User::destroy($id);
            return redirect()->route('admin.users')->with('success', 'Użytkownik został usunięty.');
        } catch (\Exception $e) {
            return redirect()->route('admin.users')->with('error', 'Nie udało się usunąć użytkownika.');
        }
    }
    
    public function userOrders($id) {
        $user = User::findOrFail($id);
        $loans = $user->loans()->with('movies')->orderByDesc('id')->paginate(10);

        return view('admin.userOrders', compact('user', 'loans'));
    }

    public function orders() {
        $loans = Loan::with(['user', 'movies.category'])->orderByDesc('id')->paginate(10);
        return view('admin.orders', compact('loans'));
    }

    public function addCategory(AddCategoryRequest $request) {
        $category = new Category();
        $category->species = $request->genre;
        $category->save();

        return redirect()->route('admin.movies')->with('success', 'Kategoria została dodana pomyślnie.');
    }

    public function setSuperPromoPrice(SetSuperPromoPriceRequest $request, $id)
    {
        $movie = Movie::findOrFail($id);

        $movie->old_price = $movie->price_day;
        $movie->price_day = $request->super_promo_price;
        $movie->super_promo_price = $request->super_promo_price;
        $movie->last_promo_update = now();
        $movie->save();

        return redirect()->route('admin.movies')->with('success', 'Super promocja została ustawiona.');
    }
}
