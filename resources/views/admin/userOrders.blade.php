{{--
    Admin: one user's orders (/admin/users/{id}/orders).

    Every loan the user placed, newest first, with its films, period, price
    and status, ten per page. Laid out like the all-orders list.
--}}
@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Zamówienia użytkownika ' . $user->first_name . ' ' . $user->last_name . ' - panel administratora - RentalVOD',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Użytkownicy', 'url' => route('admin.users')],
            ['label' => 'Zamówienia: ' . $user->first_name . ' ' . $user->last_name],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.error')
        @include('layouts.errors')

        <header class="rv-page-header">
            <h1>Zamówienia użytkownika</h1>
            <div class="rv-who"><x-avatar :user="$user" /><p>{{ $user->fullName() }}, {{ $user->email }}</p></div>
        </header>

        <dl class="rv-stats">
            <div>
                <dt>Zamówienia</dt>
                <dd class="rv-stats__big">{{ $loans->total() }}</dd>
            </div>
            <div>
                <dt>Łącznie wydano</dt>
                <dd class="rv-stats__big rv-num">{{ number_format((float) $user->loans()->sum('price'), 2, ',', ' ') }} zł</dd>
            </div>
            <div>
                <dt>Konto</dt>
                <dd><a href="{{ route('admin.editUser', $user->id) }}">Edytuj dane użytkownika</a></dd>
            </div>
        </dl>

        <section class="rv-section rv-section--tight" aria-labelledby="user-orders-heading">
            <h2 id="user-orders-heading">Historia zamówień</h2>

            @if ($loans->isEmpty())
                <div class="rv-empty">
                    <h3>Brak zamówień</h3>
                    <p>Ten użytkownik nie złożył jeszcze żadnego zamówienia.</p>
                </div>
            @else
                <div class="table-responsive rv-table-stack" tabindex="0">
                    <table class="table table-hover">
                        <caption>Zamówienia użytkownika od najnowszego, z filmami, okresem, ceną i statusem.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Nr</th>
                                <th scope="col">Filmy</th>
                                <th scope="col">Data rozpoczęcia</th>
                                <th scope="col">Data zakończenia</th>
                                <th scope="col">Cena całkowita</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <th scope="row" data-label="Nr">#{{ $loan->id }}</th>
                                    <td data-label="Filmy" class="rv-row-wide">
                                        @forelse ($loan->movies as $movie)
                                            <a href="{{ route('movies.show', $movie->id) }}">{{ $movie->title }}</a>@if (! $loop->last), @endif
                                        @empty
                                            Brak filmów
                                        @endforelse
                                    </td>
                                    <td data-label="Od">
                                        <time datetime="{{ \Carbon\Carbon::parse($loan->start)->toDateString() }}">{{ \Carbon\Carbon::parse($loan->start)->format('d.m.Y') }}</time>
                                    </td>
                                    <td data-label="Do">
                                        <time datetime="{{ \Carbon\Carbon::parse($loan->end)->toDateString() }}">{{ \Carbon\Carbon::parse($loan->end)->format('d.m.Y') }}</time>
                                    </td>
                                    <td class="rv-num" data-label="Cena">{{ number_format((float) $loan->price, 2, ',', ' ') }} zł</td>
                                    <td data-label="Status"><span class="rv-status {{ $loan->status !== 'zwrócone' ? 'rv-status--live' : '' }}">{{ $loan->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($loans->hasPages())
                    <nav class="mt-4 d-flex justify-content-center" aria-label="Paginacja zamówień użytkownika">
                        {{ $loans->onEachSide(1)->links('vendor.pagination.rentalvod') }}
                    </nav>
                @endif
            @endif
        </section>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
