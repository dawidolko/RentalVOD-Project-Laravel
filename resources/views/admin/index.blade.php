{{--
    Admin dashboard (/admin).

    Totals for the catalogue, users and orders, the state of the promotions
    switch, a card per admin section and the five newest orders. Built from
    the same page header, stats, card and table styles as the other admin
    screens.
--}}
@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Panel administratora - RentalVOD',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora'],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.error')
        @include('layouts.errors')

        <header class="rv-page-header">
            <h1>Panel administratora</h1>
            <p>Stan wypożyczalni w liczbach i skróty do zarządzania filmami, klientami i zamówieniami.</p>
        </header>

        <section aria-labelledby="stats-heading">
            <h2 id="stats-heading" class="visually-hidden">Liczby</h2>
            <dl class="rv-stats rv-admin-stats">
                <div>
                    <dt>Filmy w katalogu</dt>
                    <dd class="rv-stats__big">{{ $stats['movies'] }}</dd>
                    <dd class="rv-text-sm rv-text-muted">Dostępne: {{ $stats['availableMovies'] }}</dd>
                </div>
                <div>
                    <dt>Klienci</dt>
                    <dd class="rv-stats__big">{{ $stats['users'] }}</dd>
                    <dd class="rv-text-sm rv-text-muted">Zarejestrowane konta</dd>
                </div>
                <div>
                    <dt>Wypożyczenia</dt>
                    <dd class="rv-stats__big">{{ $stats['loans'] }}</dd>
                    <dd class="rv-text-sm rv-text-muted">W trakcie: {{ $stats['activeLoans'] }}</dd>
                </div>
                <div>
                    <dt>Przychód</dt>
                    <dd class="rv-stats__big rv-num">{{ number_format($stats['revenue'], 2, ',', ' ') }} zł</dd>
                    <dd class="rv-text-sm rv-text-muted">Suma wszystkich zamówień</dd>
                </div>
            </dl>
        </section>

        <section class="rv-section rv-section--tight" aria-labelledby="sections-heading">
            <div class="rv-section-title">
                <div>
                    <h2 id="sections-heading">Sekcje panelu</h2>
                    <p>
                        Promocje są teraz
                        <span class="rv-status {{ $promotionsEnabled ? 'rv-status--live' : '' }}">{{ $promotionsEnabled ? 'włączone' : 'wyłączone' }}</span>
                    </p>
                </div>
            </div>

            <ul class="rv-admin-links">
                <li>
                    <a href="{{ route('admin.orders') }}" class="rv-admin-link">
                        <i class="bi bi-receipt" aria-hidden="true"></i>
                        <span>
                            <strong>Wypożyczenia</strong>
                            <span>Wszystkie zamówienia z cenami, okresami i statusem.</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.users') }}" class="rv-admin-link">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <span>
                            <strong>Użytkownicy</strong>
                            <span>Dane klientów, uprawnienia i historia zamówień.</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.movies') }}" class="rv-admin-link">
                        <i class="bi bi-film" aria-hidden="true"></i>
                        <span>
                            <strong>Filmy</strong>
                            <span>Katalog, kategorie, ceny i super promocje.</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.settings') }}" class="rv-admin-link">
                        <i class="bi bi-sliders" aria-hidden="true"></i>
                        <span>
                            <strong>Ustawienia</strong>
                            <span>Zasada rekomendacji i przełącznik promocji.</span>
                        </span>
                    </a>
                </li>
            </ul>
        </section>

        <section class="rv-section rv-section--tight" aria-labelledby="latest-heading">
            <div class="rv-section-title">
                <h2 id="latest-heading">Najnowsze zamówienia</h2>
                <a href="{{ route('admin.orders') }}">Wszystkie wypożyczenia</a>
            </div>

            @if ($latestLoans->isEmpty())
                <div class="rv-empty">
                    <h3>Brak zamówień</h3>
                    <p>Nikt jeszcze nie złożył zamówienia w serwisie.</p>
                </div>
            @else
                <div class="table-responsive rv-table-stack" tabindex="0">
                    <table class="table table-hover">
                        <caption>Pięć ostatnich zamówień z klientem, filmami, ceną i statusem.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Nr</th>
                                <th scope="col">Klient</th>
                                <th scope="col">Filmy</th>
                                <th scope="col">Okres</th>
                                <th scope="col">Cena</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestLoans as $loan)
                                <tr>
                                    <th scope="row" data-label="Nr">#{{ $loan->id }}</th>
                                    <td data-label="Klient" class="rv-row-wide">
                                        @if ($loan->user)
                                            <span class="rv-who"><x-avatar :user="$loan->user" size="sm" /><a href="{{ route('admin.userOrders', $loan->user->id) }}">{{ $loan->user->email }}<span class="visually-hidden"> (zamówienia klienta)</span></a></span>
                                        @else
                                            Konto usunięte
                                        @endif
                                    </td>
                                    <td data-label="Filmy" class="rv-row-wide">{{ $loan->movies->pluck('title')->join(', ') ?: 'Brak filmów' }}</td>
                                    <td data-label="Okres" class="rv-row-wide">
                                        <time datetime="{{ \Carbon\Carbon::parse($loan->start)->toDateString() }}">{{ \Carbon\Carbon::parse($loan->start)->format('d.m.Y') }}</time>
                                        do
                                        <time datetime="{{ \Carbon\Carbon::parse($loan->end)->toDateString() }}">{{ \Carbon\Carbon::parse($loan->end)->format('d.m.Y') }}</time>
                                    </td>
                                    <td class="rv-num" data-label="Cena">{{ number_format((float) $loan->price, 2, ',', ' ') }} zł</td>
                                    <td data-label="Status"><span class="rv-status {{ $loan->status !== 'zwrócone' ? 'rv-status--live' : '' }}">{{ $loan->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
