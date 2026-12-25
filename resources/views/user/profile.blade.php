@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Mój profil - RentalVOD',
    'metaDescription' => 'Twój profil w RentalVOD: aktualne wypożyczenia, znajomi, polecone filmy i punkty lojalnościowe.',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Mój profil']]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @if (Auth::check())
            @php $rvUser = Auth::user(); @endphp

            @include('layouts.success')
            @include('layouts.error')
            @include('layouts.errors')

            {{-- Loyalty point notifications are pushed here by profile.js. --}}
            <div id="snackbar" role="status" aria-live="polite"></div>

            {{-- Account summary --}}
            <section class="card" aria-labelledby="account-heading">
                <div class="card-body">
                    <div class="rv-account">
                        <x-avatar :user="$rvUser" size="lg" />
                        <div>
                            <h1 id="account-heading">{{ $rvUser->fullName() }}</h1>
                            <p>{{ $rvUser->email }}</p>
                        </div>
                    </div>

                    <dl class="rv-stats">
                        <div>
                            <dt>Adres</dt>
                            <dd>{{ $rvUser->address }}</dd>
                        </div>
                        @if ($rvUser->role_id != 1)
                            <div>
                                <dt>Punkty lojalnościowe</dt>
                                <dd class="rv-stats__big">{{ $rvUser->loyaltyPoints->points ?? 0 }} <span class="rv-stats__note">z 50 na darmowy film</span></dd>
                            </div>
                            <div>
                                <dt>Kod polecający</dt>
                                <dd><code>{{ $referralCode }}</code></dd>
                            </div>
                        @endif
                    </dl>

                    <div class="rv-account__actions">
                        <div class="rv-cluster">
                            <a href="{{ route('settings') }}" class="btn custom-btn">Edytuj dane</a>
                            @if ($rvUser->role_id != 1)
                                <a href="{{ route('cart.show') }}" class="btn btn-secondary">Koszyk</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary">{{ __('account_sign_out') }}</button>
                            </form>
                        </div>

                        @unless (config('demo.enabled'))
                        <form method="POST" action="{{ route('user.update_avatar') }}"
                              enctype="multipart/form-data" id="avatarForm">
                            @csrf
                            @method('PUT')
                            <label for="avatar" class="form-label">Zmień awatar</label>
                            <div class="rv-cluster" style="flex-wrap: nowrap; align-items: start;">
                                <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"
                                       class="form-control @error('avatar') is-invalid @enderror" required
                                       @error('avatar') aria-invalid="true" aria-describedby="avatar-error" @enderror>
                                <button type="submit" class="btn btn-secondary">Wyślij</button>
                            </div>
                            @include('layouts.field-error', ['field' => 'avatar'])
                        </form>
                        @endunless
                    </div>
                </div>
            </section>

            @if ($rvUser->role_id != 1)
                {{-- Friends --}}
                <section class="rv-section" aria-labelledby="friends-heading">
                    <div class="rv-section-title">
                        <div>
                            <h2 id="friends-heading">Znajomi</h2>
                            <p>Znajomym możesz polecać obejrzane filmy.</p>
                        </div>
                    </div>

                    <div class="rv-grid-2">
                        <div class="card">
                            <div class="card-body">
                                @if ($friendRequests->isNotEmpty())
                                    <h3>Zaproszenia do Ciebie</h3>
                                    <ul class="rv-people">
                                        @foreach ($friendRequests as $request)
                                    <li>
                                        <x-avatar :user="$request->user" />
                                        <span class="rv-people__who">
                                            <strong>{{ $request->user->fullName() }}</strong>
                                            <span>{{ $request->user->email }}</span>
                                        </span>
                                                <div class="rv-cluster">
                                                    <form action="{{ route('friends.acceptRequest', $request->id) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">Akceptuj<span class="visually-hidden"> zaproszenie od {{ $request->user->email }}</span></button>
                                                    </form>
                                                    <form action="{{ route('friends.declineRequest', $request->id) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="btn btn-secondary btn-sm">Odrzuć<span class="visually-hidden"> zaproszenie od {{ $request->user->email }}</span></button>
                                                    </form>
                                                </div>
                                    </li>
                                        @endforeach
                                    </ul>
                                @endif

                                <h3>Twoi znajomi</h3>
                                @if ($friends->isEmpty())
                                    <p class="rv-text-muted">Nie masz jeszcze znajomych. Wyślij pierwsze zaproszenie.</p>
                                @else
                                    <ul class="rv-people">
                                        @foreach ($friends as $friend)
                                    <li>
                                        <x-avatar :user="$friend" />
                                        <span class="rv-people__who">
                                            <strong>{{ $friend->fullName() }}</strong>
                                            <span>{{ $friend->email }}</span>
                                        </span>
                                                <form action="{{ route('friends.removeFriend', $friend->id) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-secondary btn-sm">Usuń<span class="visually-hidden"> znajomego {{ $friend->email }}</span></button>
                                                </form>
                                    </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <h3>Dodaj znajomego</h3>
                        <form method="POST" action="{{ route('friends.sendRequest') }}" class="rv-stack">
                            @csrf
                            <div>
                                <label for="email" class="form-label">E-mail znajomego</label>
                                <input type="email" id="email" name="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       placeholder="Wpisz e-mail znajomego" required
                                       autocomplete="off"
                                       role="combobox" aria-expanded="false"
                                       aria-autocomplete="list" aria-controls="emailList"
                                       aria-describedby="email-hint @error('email') email-error @enderror">
                                <span class="rv-field-hint" id="email-hint">
                                    Po wpisaniu trzech znaków zobaczysz podpowiedzi.
                                </span>
                                @include('layouts.field-error', ['field' => 'email'])

                                <div id="emailList" role="listbox" aria-label="Podpowiedzi adresów e-mail"></div>
                                <p class="visually-hidden" id="emailListStatus" aria-live="polite"></p>
                            </div>

                            <button type="submit" class="btn custom-btn">Wyślij zaproszenie</button>
                        </form>

                                @if ($pendingRequests->isNotEmpty())
                                    <h3 class="mt-4">Wysłane zaproszenia</h3>
                                    <ul class="rv-people">
                                        @foreach ($pendingRequests as $request)
                                    <li>
                                        <x-avatar :user="$request->friend" />
                                        <span class="rv-people__who">
                                            <strong>{{ $request->friend->fullName() }}</strong>
                                            <span>{{ $request->friend->email }}</span>
                                        </span>
                                                <span class="rv-text-sm rv-text-muted">Czeka na odpowiedź</span>
                                    </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Expenses chart --}}
                <section class="rv-section" aria-labelledby="expenses-heading">
                        <div class="rv-section-title">
                            <div>
                                <h2 id="expenses-heading">Wydatki</h2>
                                <p>Wypożyczenia z ostatnich 30 dni, według dnia rozpoczęcia.</p>
                            </div>
                            @if ($expensesData->count() > 7)
                            <div class="rv-cluster">
                                <button id="prevWeek" type="button" class="btn btn-secondary"><i class="bi bi-chevron-left" aria-hidden="true"></i>Poprzedni</button>
                                <button id="nextWeek" type="button" class="btn btn-secondary">Następny<i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                            </div>
                            @endif
                        </div>

                    @if ($expensesData->isEmpty())
                        <p class="rv-text-muted">W ostatnich 30 dniach nie było żadnego wypożyczenia.</p>
                    @else
                    <div class="card">
                        <div class="card-body">
                        <div class="chart-container">
                            <canvas id="expensesChart"
                                    role="img"
                                    aria-label="Wykres słupkowy wydatków według dnia. Dokładne wartości są w tabeli wypożyczeń poniżej."></canvas>
                        </div>

                        <p class="visually-hidden" id="expensesStatus" aria-live="polite"></p>
                        </div>
                    </div>
                    @endif
                </section>

                {{-- Current loans --}}
                <section class="rv-section" aria-labelledby="loans-heading">
                    <div class="rv-section-title">
                        <h2 id="loans-heading">Twoje wypożyczenia</h2>
                    </div>

                    @if ($loans->isEmpty())
                        <div class="rv-empty">
                            <h3>Brak wypożyczonych filmów</h3>
                            <p>Nie masz jeszcze żadnego wypożyczenia. Przejrzyj katalog i wybierz pierwszy film.</p>
                            <a href="{{ route('movies.index') }}" class="btn custom-btn">Przeglądaj filmy</a>
                        </div>
                    @else
                        <div class="table-responsive rv-table-stack" tabindex="0">
                            <table class="table">
                                <caption>Film obejrzysz w dniach wypożyczenia.</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Film</th>
                                        <th scope="col">Data rozpoczęcia</th>
                                        <th scope="col">Data zakończenia</th>
                                        <th scope="col">Cena całkowita</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Akcje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($loans as $loan)
                                        @foreach ($loan->movies as $movie)
                                            @php
                                                // Looked up once per page in UsersController@showProfile.
                                                $premiumMovie = $premiumMovieIds->has($movie->id);
                                                $existingOpinion = $opinionMovieIds->has($movie->id);
                                            @endphp
                                            <tr>
                                                <th scope="row" class="rv-row-title">
                                                    <span class="rv-who">
                                                        <x-cover :movie="$movie" plain class="rv-thumb" />
                                                        <a href="{{ route('movies.show', $movie->id) }}">{{ $movie->title }}</a>
                                                    </span>
                                                </th>
                                                <td class="rv-num" data-label="Od">
                                                    <time datetime="{{ \Carbon\Carbon::parse($loan->start)->toDateString() }}">
                                                        {{ \Carbon\Carbon::parse($loan->start)->format('d.m.Y') }}
                                                    </time>
                                                </td>
                                                <td class="rv-num" data-label="Do">
                                                    <time datetime="{{ \Carbon\Carbon::parse($loan->end)->toDateString() }}">
                                                        {{ \Carbon\Carbon::parse($loan->end)->format('d.m.Y') }}
                                                    </time>
                                                </td>
                                                <td class="rv-num" data-label="Koszt">{{ \App\Support\Polish::price($loan->price) }}</td>
                                                <td data-label="Status"><span class="rv-status {{ $loan->status !== 'zwrócone' ? 'rv-status--live' : '' }}">{{ $loan->status }}</span></td>
                                                <td class="rv-row-actions">
                                                    <div class="rv-loan-actions">
                                                        @if ($loan->isCurrent())
                                                            <a href="{{ route($premiumMovie ? 'loans.premium' : 'loans.show', $movie->id) }}" class="btn btn-primary btn-sm">Oglądaj<span class="visually-hidden"> film {{ $movie->title }}</span></a>
                                                        @endif

                                                        {{-- Opinion --}}
                                                        @if ($existingOpinion)
                                                            <p class="rv-text-muted rv-text-sm mb-0">Dodałeś już opinię dla tego filmu.</p>
                                                        @elseif (! config('demo.enabled'))
                                                            <button type="button" class="btn btn-secondary btn-sm"
                                                                    aria-expanded="false" aria-controls="review-form-{{ $loan->id }}"
                                                                    onclick="toggleReviewForm({{ $loan->id }}, this)">
                                                                Dodaj opinię<span class="visually-hidden"> o filmie {{ $movie->title }}</span>
                                                            </button>

                                                            <div id="review-form-{{ $loan->id }}" hidden>
                                                                <form action="{{ route('opinions.store') }}" method="POST" class="rv-stack" style="gap: var(--rv-space-2);">
                                                                    @csrf
                                                                    <input type="hidden" name="movie_id" value="{{ $movie->id }}">
                                                                    <label for="opinion-{{ $loan->id }}" class="form-label">
                                                                        Twoja opinia o filmie {{ $movie->title }}
                                                                    </label>
                                                                    <textarea id="opinion-{{ $loan->id }}" name="content" rows="3"
                                                                              class="form-control" placeholder="Wpisz swoją opinię" required></textarea>
                                                                    <button type="submit" class="btn btn-primary btn-sm">Wyślij opinię</button>
                                                                </form>
                                                            </div>
                                                        @endif

                                                        {{-- Premium --}}
                                                        @if ($premiumMovie)
                                                            <p class="rv-text-muted rv-text-sm mb-0">Jakość premium odblokowana.</p>
                                                        @elseif ($loan->isCurrent())
                                                            <button type="button" class="btn btn-secondary btn-sm"
                                                                    aria-expanded="false" aria-controls="payment-form-{{ $loan->id }}"
                                                                    onclick="togglePaymentForm({{ $loan->id }}, this)">
                                                                Kup jakość premium<span class="visually-hidden"> dla filmu {{ $movie->title }}</span>
                                                            </button>

                                                            @if (($rvUser->loyaltyPoints->points ?? 0) >= 50)
                                                                <form method="POST" action="{{ route('user.upgradeToPremium', $movie->id) }}"
                                                                      id="points-form-{{ $loan->id }}">
                                                                    @csrf
                                                                    <button type="submit" class="btn btn-secondary btn-sm w-100">
                                                                        Kup premium za punkty<span class="visually-hidden"> dla filmu {{ $movie->title }}</span>
                                                                    </button>
                                                                </form>
                                                            @endif

                                                            <form method="POST" action="{{ route('user.upgradeToPremium', $movie->id) }}"
                                                                  id="payment-form-{{ $loan->id }}" hidden>
                                                                @csrf
                                                                <input type="hidden" name="payment" value="card">
                                                                <fieldset>
                                                                    <legend style="font-size: var(--rv-text-base);">
                                                                        {{ config('demo.enabled') ? 'Płatność' : 'Dane karty kredytowej' }}
                                                                    </legend>

                                                                    <div class="rv-stack" style="gap: var(--rv-space-3);">
                                                                        @if (config('demo.enabled'))
                                                                            <p class="rv-field-hint mt-0">{{ __('demo_payment') }}</p>
                                                                        @else
                                                                        <div>
                                                                            <label for="cardNumber-{{ $loan->id }}" class="form-label">Numer karty</label>
                                                                            <input type="text" id="cardNumber-{{ $loan->id }}"
                                                                                   class="form-control" pattern="\d{16}" inputmode="numeric"
                                                                                   autocomplete="cc-number" required
                                                                                   aria-describedby="cardNumber-hint-{{ $loan->id }}">
                                                                            <span class="rv-field-hint" id="cardNumber-hint-{{ $loan->id }}">16 cyfr, bez spacji.</span>
                                                                        </div>

                                                                        <div>
                                                                            <label for="expiryDate-{{ $loan->id }}" class="form-label">Data ważności</label>
                                                                            <input type="month" id="expiryDate-{{ $loan->id }}"
                                                                                   class="form-control" autocomplete="cc-exp" required>
                                                                        </div>

                                                                        <div>
                                                                            <label for="cvv-{{ $loan->id }}" class="form-label">Kod CVV</label>
                                                                            <input type="text" id="cvv-{{ $loan->id }}"
                                                                                   class="form-control" pattern="\d{3}" inputmode="numeric"
                                                                                   autocomplete="cc-csc" required
                                                                                   aria-describedby="cvv-hint-{{ $loan->id }}">
                                                                            <span class="rv-field-hint" id="cvv-hint-{{ $loan->id }}">3 cyfry z tyłu karty.</span>
                                                                        </div>
                                                                        @endif

                                                                        <button type="submit" class="btn btn-primary btn-sm">Zapłać</button>
                                                                    </div>
                                                                </fieldset>
                                                            </form>
                                                        @endif

                                                        {{-- Recommend --}}
                                                        <button type="button" class="btn btn-secondary btn-sm"
                                                                aria-expanded="false" aria-controls="recommendation-form-{{ $loan->id }}"
                                                                onclick="toggleRecommendationForm({{ $loan->id }}, this)">
                                                            Poleć film<span class="visually-hidden"> {{ $movie->title }} znajomemu</span>
                                                        </button>

                                                        <div id="recommendation-form-{{ $loan->id }}" hidden>
                                                            @if ($friends->isEmpty())
                                                                <p class="rv-text-muted rv-text-sm mb-0">
                                                                    Nie masz znajomych, którym możesz polecić film.
                                                                </p>
                                                            @else
                                                                <form action="{{ route('movies.recommend', $movie->id) }}" method="POST"
                                                                      class="rv-stack" style="gap: var(--rv-space-2);">
                                                                    @csrf
                                                                    <label for="friend_id-{{ $loan->id }}" class="form-label">Wybierz znajomego</label>
                                                                    <select name="friend_id" id="friend_id-{{ $loan->id }}" class="form-select" required>
                                                                        @foreach ($friends as $friend)
                                                                            <option value="{{ $friend->id }}">{{ $friend->email }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                    <button type="submit" class="btn btn-primary btn-sm">Poleć</button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($loans->hasPages())
                            <nav class="mt-4 d-flex justify-content-center" aria-label="Paginacja listy wypożyczeń">
                                {{ $loans->onEachSide(1)->links('vendor.pagination.rentalvod') }}
                            </nav>
                        @endif
                    @endif
                </section>

                {{-- Recommendations --}}
                <section class="rv-section" aria-labelledby="recommendations-heading">
                    <div class="rv-section-title">
                        <h2 id="recommendations-heading">Polecone filmy</h2>
                    </div>

                    @if ($recommendations->isEmpty())
                        <div class="rv-empty">
                            <h3>Brak poleconych filmów</h3>
                            <p>Gdy znajomi polecą Ci film, pojawi się on w tym miejscu.</p>
                        </div>
                    @else
                        <div class="table-responsive rv-table-stack" tabindex="0">
                            <table class="table">
                                <caption>Filmy polecone Ci przez znajomych.</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Film</th>
                                        <th scope="col">Polecający</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Akcje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recommendations as $recommendation)
                                        <tr>
                                            <th scope="row" class="rv-row-title">
                                                <span class="rv-who">
                                                    <x-cover :movie="$recommendation->movie" plain class="rv-thumb" />
                                                    {{ $recommendation->movie->title }}
                                                </span>
                                            </th>
                                            <td data-label="Polecający" class="rv-row-wide">
                                                <span class="rv-who"><x-avatar :user="$recommendation->user" size="sm" />{{ $recommendation->user?->fullName() ?? 'Konto usunięte' }}</span>
                                            </td>
                                            <td data-label="Status">{{ $recommendation->status }}</td>
                                            <td class="rv-row-actions">
                                                <a href="{{ route('movies.show', $recommendation->movie->id) }}" class="btn btn-primary btn-sm">
                                                    Zobacz film<span class="visually-hidden"> {{ $recommendation->movie->title }}</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        @else
            <div class="rv-empty">
                <h1>Zaloguj się, aby zobaczyć profil</h1>
                <p>Profil jest dostępny tylko dla zalogowanych użytkowników.</p>
                <a href="{{ route('login') }}" class="btn custom-btn">Zaloguj się</a>
            </div>
        @endif
    </main>

    @include('layouts.footer', ['fixedBottom' => false])

    @auth
        @if (Auth::user()->role_id != 1)
            <script src="{{ asset('vendor/chart.js/chart.umd.min.js') }}"></script>
            <script>
                // Server-supplied data for profile.js.
                window.rvProfileData = {
                    expenses: @json($expensesData),
                    searchUsersUrl: @json(url('/search-users')),
                    pointsMessage: @json(session('points_message')),
                };
            </script>
            <script defer src="{{ asset('js/profile.js') }}"></script>
        @endif
    @endauth
</body>

</html>
