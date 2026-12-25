@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Koszyk - RentalVOD',
    'metaDescription' => 'Twój koszyk w RentalVOD. Ustal daty wypożyczenia i przejdź do płatności.',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Koszyk']]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @if (Auth::check())
            @php
                $user = Auth::user();
                $loyaltyPoints = $user->loyaltyPoints->points ?? 0;
                $canRentForFree = $loyaltyPoints >= 50;
                $cart = session('cart', []);
                $films = \App\Models\Movie::with('category')->findMany(array_keys($cart))->keyBy('id');
                $today = now()->toDateString();
                $lastDay = fn (string $start) => \Carbon\Carbon::parse($start)->addDays(\App\Http\Requests\UpdateCartRequest::MAX_DAYS - 1)->toDateString();
                $total = 0;
            @endphp

            <header class="rv-page-header">
                <h1>Twój koszyk</h1>
                <p>
                    Masz {{ $loyaltyPoints }}
                    {{ \App\Support\Polish::plural((int) $loyaltyPoints, 'punkt lojalnościowy', 'punkty lojalnościowe', 'punktów lojalnościowych') }}.
                    @unless ($canRentForFree)
                        Brakuje {{ 50 - $loyaltyPoints }} do darmowego wypożyczenia.
                    @endunless
                </p>
            </header>

            @include('layouts.success')
            @include('layouts.error')
            @include('layouts.errors')

            @if (count($cart) > 0)
                <section aria-labelledby="cart-items-heading">
                    <h2 id="cart-items-heading" class="visually-hidden">Pozycje w koszyku</h2>

                    <div class="table-responsive rv-table-stack" tabindex="0">
                        <table class="table table-hover">
                            <caption>Filmy w koszyku z okresem wypożyczenia i kosztem.</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Film</th>
                                    <th scope="col">Cena za dzień</th>
                                    <th scope="col">Od</th>
                                    <th scope="col">Do</th>
                                    <th scope="col">Koszt</th>
                                    <th scope="col">Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cart as $id => $details)
                                    @php
                                        $startDate = new DateTime($details['start'] ?? now());
                                        $endDate = new DateTime($details['end'] ?? now());
                                        $diff = $startDate > $endDate ? 0 : $startDate->diff($endDate)->days + 1;
                                        $subTotal = $details['price'] * $diff;
                                        $total += $subTotal;
                                    @endphp
                                    <tr data-price="{{ $details['price'] }}">
                                        <th scope="row" class="rv-row-title">
                                            <span class="rv-who">
                                                <x-cover :movie="$films[$id]" plain class="rv-thumb" />
                                                <a href="{{ route('movies.show', ['id' => $id]) }}">{{ $details['name'] }}</a>
                                            </span>
                                        </th>
                                        <td class="rv-num rv-row-wide" data-label="Cena za dzień">{{ \App\Support\Polish::price($details['price']) }}</td>
                                        <td data-label="Od">
                                            <label for="start-{{ $id }}" class="visually-hidden">
                                                Data rozpoczęcia wypożyczenia filmu {{ $details['name'] }}
                                            </label>
                                            <input type="date" id="start-{{ $id }}" form="update-form-{{ $id }}"
                                                   name="start" class="date-input form-control" required
                                                   min="{{ $today }}" value="{{ $details['start'] ?? $today }}">
                                        </td>
                                        <td data-label="Do">
                                            <label for="end-{{ $id }}" class="visually-hidden">
                                                Data zakończenia wypożyczenia filmu {{ $details['name'] }}
                                            </label>
                                            <input type="date" id="end-{{ $id }}" form="update-form-{{ $id }}"
                                                   name="end" class="date-input form-control" required
                                                   min="{{ $details['start'] ?? $today }}" max="{{ $lastDay($details['start'] ?? $today) }}"
                                                   value="{{ $details['end'] ?? $today }}">
                                        </td>
                                        <td class="total-cost rv-num" data-label="Koszt">{{ \App\Support\Polish::price($subTotal) }}</td>
                                        <td class="rv-row-actions">
                                            <div class="rv-cluster">
                                                <form id="update-form-{{ $id }}"
                                                      action="{{ route('cart.update', ['movie_id' => $id]) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-secondary">
                                                        Zapisz daty<span class="visually-hidden"> filmu {{ $details['name'] }}</span>
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('cart.remove', $id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-secondary">
                                                        Usuń<span class="visually-hidden"> film {{ $details['name'] }} z koszyka</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="rv-field-hint">Film wypożyczysz najwyżej na {{ \App\Http\Requests\UpdateCartRequest::MAX_DAYS }} dni. Po zmianie dat wybierz „Zapisz daty”.</p>
                </section>

                <section class="rv-section rv-section--tight card" aria-labelledby="checkout-heading">
                    <div class="card-body rv-stack">
                    <div class="rv-checkout">
                        <h2 id="checkout-heading">Razem <strong id="total-display" class="rv-num" aria-live="polite">{{ \App\Support\Polish::price($total) }}</strong></h2>
                        @unless ($canRentForFree)
                            <button id="checkout-button" type="button" class="btn custom-btn" aria-expanded="false" aria-controls="payment-section">
                                Przejdź do płatności
                            </button>
                        @endunless
                    </div>

                    @if ($canRentForFree)
                        <div class="alert alert-info" role="status">
                            <span class="rv-alert-title">Możesz wypożyczyć za punkty</span>
                            Masz wystarczająco punktów, aby wypożyczyć film za darmo. Przy płatności zostanie odjęte 50 punktów.
                        </div>
                        <form action="{{ route('checkout') }}" method="post">
                            @csrf
                            <input type="hidden" name="usePoints" value="1">
                            <button type="submit" class="btn custom-btn">Wypożycz za punkty</button>
                        </form>
                    @else
                        <div id="payment-section" hidden>
                            <div>
                                <h3>{{ config('demo.enabled') ? 'Płatność' : 'Dane karty' }}</h3>
                                <p class="rv-field-hint mb-3" style="margin-top: 0;">{{ config('demo.enabled') ? __('demo_payment') : 'Projekt demonstracyjny: płatność jest symulowana, numer karty nie opuszcza przeglądarki i nic nie zostanie pobrane.' }}</p>
                                <form action="{{ route('checkout') }}" method="post" class="rv-stack" style="max-width: 28rem;">
                                    @csrf
                                    <input type="hidden" name="payment" value="card">

                                    @unless (config('demo.enabled'))
                                    <div>
                                        <label for="cardNumber" class="form-label">Numer karty</label>
                                        <input type="text" id="cardNumber" required
                                               pattern="\d{16}" inputmode="numeric" autocomplete="cc-number"
                                               class="form-control" aria-describedby="cardNumber-hint">
                                        <span class="rv-field-hint" id="cardNumber-hint">16 cyfr, bez spacji.</span>
                                    </div>

                                    <div>
                                        <label for="cvv" class="form-label">Kod CVV</label>
                                        <input type="text" id="cvv" required
                                               pattern="\d{3}" inputmode="numeric" autocomplete="cc-csc"
                                               class="form-control" aria-describedby="cvv-hint">
                                        <span class="rv-field-hint" id="cvv-hint">3 cyfry z tyłu karty.</span>
                                    </div>

                                    <div>
                                        <label for="expiryDate" class="form-label">Data ważności</label>
                                        <input type="month" id="expiryDate" required
                                               autocomplete="cc-exp" class="form-control">
                                    </div>
                                    @endunless

                                    <button type="submit" class="btn custom-btn">Zapłać {{ \App\Support\Polish::price($total) }}</button>
                                </form>
                            </div>
                        </div>
                    @endif
                    </div>
                </section>
            @else
                <div class="rv-empty">
                    <h2>Twój koszyk jest pusty</h2>
                    <p>Nie dodałeś jeszcze żadnego filmu. Przejrzyj katalog i wybierz coś dla siebie.</p>
                    <a href="{{ route('movies.index') }}" class="btn custom-btn">Przeglądaj filmy</a>
                </div>
            @endif
        @else
            <div class="rv-empty">
                <h1>Zaloguj się, aby zobaczyć koszyk</h1>
                <p>Koszyk jest dostępny tylko dla zalogowanych użytkowników.</p>
                <a href="{{ route('login') }}" class="btn custom-btn">Zaloguj się</a>
            </div>
        @endif
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
    <script defer src="{{ \App\Support\Assets::url('js/cart.js') }}"></script>
</body>

</html>
