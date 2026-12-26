<?php

namespace App\Http\Controllers;

use App\Enums\FriendshipStatus;
use App\Models\Loan;
use App\Models\Movie;
use App\Models\Opinion;
use App\Models\PremiumMovie;
use DateTime;
use Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Enums\StatusLoan;
use App\Http\Requests\UpdateAddressRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateAvatarRequest;
use App\Http\Requests\UpdateCartRequest;
use App\Models\Friendship;
use App\Models\Recommendation;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function showProfile()
    {
        $user_id = Auth::id();
        $loans = Loan::with('movies.category')->where('user_id', $user_id)->orderByDesc('start')->orderByDesc('id')->paginate(5);

        // Premium unlocks and opinions for the films on this page, fetched in
        // two queries instead of two per table row.
        $pageMovieIds = $loans->getCollection()->flatMap->movies->pluck('id')->unique();
        $premiumMovieIds = PremiumMovie::where('user_id', $user_id)
            ->whereIn('movie_id', $pageMovieIds)
            ->pluck('movie_id')
            ->flip();
        $opinionMovieIds = Opinion::where('user_id', $user_id)
            ->whereIn('movie_id', $pageMovieIds)
            ->pluck('movie_id')
            ->flip();

        $referralCode = Auth::user()->referralCode->code ?? 'Brak';
    
        $expensesData = Loan::where('user_id', $user_id)
            ->where('start', '>=', now()->subMonth())
            ->selectRaw('DATE(start) as date, SUM(price) as amount')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'amount' => $item->amount
                ];
            });
    
        $friendRequests = Friendship::with('user')->where('friend_id', $user_id)->where('status', FriendshipStatus::Pending)->get();
        
        $friends = Friendship::with(['user', 'friend'])->where(function($query) use ($user_id) {
            $query->where('user_id', $user_id)
                  ->orWhere('friend_id', $user_id);
        })->where('status', FriendshipStatus::Accepted)->get()->map(function ($friendship) use ($user_id) {
            return $friendship->user_id == $user_id ? $friendship->friend : $friendship->user;
        })->unique('id');
    
        /* Only what the sender typed: the name and the picture belong to a person who has not agreed yet. */
        $sentInvitations = collect(session(FriendshipController::SENT, []))
            ->diffUsing($friends->pluck('email'), fn ($a, $b) => strcasecmp($a, $b))->values();
        $recommendations = Recommendation::with(['movie.category', 'user'])->where('friend_id', $user_id)->get();
    
        return view('user.profile', compact('loans', 'premiumMovieIds', 'opinionMovieIds', 'referralCode', 'expensesData', 'friendRequests', 'friends', 'sentInvitations', 'recommendations'));
    }
    
    public function showMovie($movie_id)
    {
        $movie = Movie::findOrFail($movie_id);
        if (! $this->isRentedNow($movie->id)) {
            return $this->noAccess('Film obejrzysz w dniach swojego wypożyczenia. Teraz nie masz do niego dostępu.');
        }

        return view('loans.show', compact('movie'));
    }

    /** The signed-in customer has a rental of the film that runs today. */
    private function isRentedNow(int $movieId): bool
    {
        return Loan::current()->where('user_id', Auth::id())
            ->whereHas('movies', fn ($query) => $query->whereKey($movieId))
            ->exists();
    }

    /**
     * The recording for the player. It never lies in the public folder: the same check as for the player's page stands
     * before every request for it. In the demo container nginx sends the file (deploy/nginx.conf sets FILMS_ACCEL), so a
     * long film does not hold one of the three PHP workers.
     */
    public function recording(Request $request, Movie $movie)
    {
        return $this->filmFile($request, $movie, $movie->media()?->recordingPath(), 'video/mp4');
    }

    public function captions(Request $request, Movie $movie)
    {
        return $this->filmFile($request, $movie, $movie->media()?->captionsPath(), 'text/vtt; charset=UTF-8');
    }

    private function filmFile(Request $request, Movie $movie, ?string $path, string $type)
    {
        abort_unless($this->isRentedNow($movie->id), 403);
        abort_unless($path !== null && is_file($path), 404);

        if ($prefix = $request->server('FILMS_ACCEL')) {
            return response('', 200, ['Content-Type' => $type, 'X-Accel-Redirect' => $prefix.basename($path)]);
        }

        return response()->file($path, ['Content-Type' => $type]);
    }

    /** Back to the page the visitor came from, or to the profile when the address was typed in. */
    private function noAccess(string $message)
    {
        return redirect()->back(fallback: route('user.profile'))->with('error', $message);
    }

    public function showPremiumMovie($movie_id)
    {
        $movie = Movie::findOrFail($movie_id);
        $unlocked = PremiumMovie::where('movie_id', $movie->id)->where('user_id', Auth::id())->exists();
        if (! $unlocked || ! $this->isRentedNow($movie->id)) {
            return $this->noAccess('Nie masz teraz dostępu do wersji premium tego filmu.');
        }

        return view('loans.premium', compact('movie'));
    }

    public function showCart()
    {
        if (Auth::user()->role_id == 1) {
            return redirect('/')->withErrors(['error' => 'Administratorzy nie mają dostępu do koszyka.']);
        }

        // Prices can change while a film waits in the cart (a promotion ends or
        // an admin sets a super promotion), so the cart always shows today's.
        $this->refreshCartPrices();
    
        return view('user.cart');
    }     

    public function showSettings()
    {
        return view('user.settings');
    }

    public function update(UpdateAddressRequest $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->address = $request->validated()['address'];
            $user->save();
            return back()->with('success', 'Dane zostały zaktualizowane.');
        }

        return back()->with('error', 'Nie udało się zaktualizować danych.');
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Obecne hasło jest nieprawidłowe']);
        }

        /* A new remember token and session: whoever was signed in elsewhere has to sign in again. */
        $user->password = Hash::make($request->validated()['new_password']);
        $user->setRememberToken(Str::random(60));
        $user->save();
        Auth::login($user);
        return back()->with('success', 'Hasło zostało zmienione.');
    }

    public function updateAvatar(UpdateAvatarRequest $request)
    {
        $user = Auth::user();
        $previous = $user->hasOwnAvatar() ? substr($user->avatar, strlen('storage/')) : null;
        $user->avatar = 'storage/' . $request->file('avatar')->store('avatars', 'public');
        $user->save();
        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('success', 'Awatar został zaktualizowany.');
    }

    public function addToCart(Request $request, $movie_id)
    {
        $user = Auth::user();
        if ($user->role_id == 1) {
            return redirect('/')->withErrors(['error' => 'Administratorzy nie mogą dodawać rzeczy do koszyka.']);
        }
    
        $movie = Movie::findOrFail($movie_id);
        if ($movie->available !== 'dostępny') {
            return back()->with('error', 'Tego filmu nie można teraz wypożyczyć.');
        }
        $cart = session()->get('cart', []);
        // The price the film card and page show (MovieService::priceFor).
        $price = $movie->currentPrice()->price;
    
        if (!isset($cart[$movie_id])) {
            $cart[$movie_id] = [
                "name" => $movie->title,
                "price" => $price,
                "quantity" => 1,
                "totalCost" => $price,
                "start" => now()->toDateString(),
                "end" => now()->toDateString(),
            ];
        } else {
            $cart[$movie_id]['price'] = $price;
            $cart[$movie_id]['quantity'] += 1;
            $cart[$movie_id]['totalCost'] = $cart[$movie_id]['quantity'] * $price;
        }
    
        session()->put('cart', $cart);
        return redirect()->route('cart.show')->with('success', 'Film dodany do koszyka.');
    }

    public function removeFromCart($movie_id)
    {
        $cart = session('cart', []);
        if (isset($cart[$movie_id])) {
            unset($cart[$movie_id]);
            session(['cart' => $cart]);
        }

        return back()->with('success', 'Produkt został usunięty z koszyka.');
    }

    public function checkout(Request $request)
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.show')->with('error', 'Koszyk jest pusty.');
        }
    
        // Charge today's price, the one the cart page showed, not a copy kept
        // in the session since the film was added.
        $cart = $this->refreshCartPrices();
        if (empty($cart)) {
            return redirect()->route('cart.show')->with('error', 'Filmy z koszyka nie są już dostępne.');
        }

        return DB::transaction(fn () => $this->placeOrder($cart));
    }

    /** Stores the rentals and settles the points; the row of points is locked, so two clicks cannot spend them twice. */
    private function placeOrder(array $cart)
    {
        $user = Auth::user();
        $user->setRelation('loyaltyPoints', $user->loyaltyPoints()->lockForUpdate()->first());
        $loyaltyPoints = $user->loyaltyPoints->points ?? 0;
        $today = now()->toDateString();

        foreach ($cart as $details) {
            if (empty($details['start']) || empty($details['end']) || $details['start'] < $today) {
                return redirect()->route('cart.show')->with('error', 'Sprawdź daty wypożyczenia każdego z filmów.');
            }
        }
    
        foreach ($cart as $id => $details) {
            $startDate = new DateTime($details['start']);
            $endDate = new DateTime($details['end']);

            $loan = new Loan();
            $loan->user_id = $user->id;
            $loan->start = $startDate->format('Y-m-d');
            $loan->end = $endDate->format('Y-m-d');
            $diff = $endDate->diff($startDate)->days + 1;
            
            $moviePrice = $details['price'];
            if ($loyaltyPoints >= 50) {
                $moviePrice = 0;
                $loyaltyPoints -= 50; 
                $user->loyaltyPoints->points = $loyaltyPoints;
                $user->loyaltyPoints->save();
            }
    
            $loan->price = $moviePrice * $diff;
            $loan->status = StatusLoan::WYNAJEM;
            $loan->save();
    
            $loan->movies()->attach($id);
    
            if ($moviePrice > 0) {
                $pointsEarned = 10; 
                $userLoyaltyPoints = $user->loyaltyPoints()->firstOrCreate(['user_id' => $user->id]);
                $userLoyaltyPoints->points += $pointsEarned;
                $userLoyaltyPoints->save();
    
                session()->flash('points_message', "Zdobyłeś $pointsEarned punktów lojalnościowych!");
            }
        }
    
        session()->forget('cart');
        return redirect()->route('user.profile')->with('success', 'Zakup udany. Produkty zostały dodane do Twojej historii wypożyczeń.');
    }    

    /**
     * Sets each cart line to the film's current price and drops films that
     * no longer exist or cannot be rented. Returns the refreshed cart.
     */
    private function refreshCartPrices(): array
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return $cart;
        }

        $movies = Movie::whereIn('id', array_keys($cart))->where('available', 'dostępny')->get()->keyBy('id');
        foreach ($cart as $id => $details) {
            if (! $movies->has($id)) {
                unset($cart[$id]);
                continue;
            }
            $price = $movies[$id]->currentPrice()->price;
            $cart[$id]['price'] = $price;
            $cart[$id]['totalCost'] = ($details['quantity'] ?? 1) * $price;
        }

        session(['cart' => $cart]);

        return $cart;
    }

    public function updateCart(UpdateCartRequest $request, $movie_id)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$movie_id])) {
            $validatedData = $request->validated();
            $cart[$movie_id]['start'] = $validatedData['start'];
            $cart[$movie_id]['end'] = $validatedData['end'];

            session()->put('cart', $cart);
            return back()->with('success', 'Daty wypożyczenia zaktualizowane.');
        }

        return back()->with('error', 'Film nie znaleziony w koszyku.');
    }

    public function upgradeToPremium(Request $request, Movie $movie)
    {
        if (! $this->isRentedNow($movie->id)) {
            return $this->noAccess('Jakość premium kupisz tylko do filmu, który masz teraz wypożyczony.');
        }

        return DB::transaction(function () use ($request, $movie) {
            $user = Auth::user();
            $points = $user->loyaltyPoints()->lockForUpdate()->first();
            $enough = ($points->points ?? 0) >= 50;

            if (PremiumMovie::where('user_id', $user->id)->where('movie_id', $movie->id)->exists()) {
                return back()->with('success', 'Ten film masz już w jakości premium.');
            }
            /* The card form is a simulation: the numbers stay in the browser and only the choice arrives here. */
            if (! $enough && ! config('demo.enabled') && $request->input('payment') !== 'card') {
                return back()->with('error', 'Masz za mało punktów. Wybierz płatność kartą.');
            }
            if ($enough && $request->input('payment') !== 'card') {
                $points->decrement('points', 50);
            }
            PremiumMovie::create(['user_id' => $user->id, 'movie_id' => $movie->id]);

            return back()->with('success', 'Jakość premium została odblokowana.');
        });
    }
}
