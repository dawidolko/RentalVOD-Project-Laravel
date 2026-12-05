@php
    $rvIsAdmin = Auth::check() && Auth::user()->role_id == 1;

    $rvEffectivePrice = !empty($movie->super_promo_price)
        ? $movie->super_promo_price
        : (($promotionsEnabled && !empty($promoPrice)) ? $promoPrice : $movie->price_day);

    // Movie schema for rich results. The star figure on the page is the
    // catalogue rating, not an average of viewer opinions (opinions carry no
    // score), so no aggregateRating is claimed; the opinions shown on the
    // page are listed as reviews instead.
    $rvSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Movie',
        'name' => $movie->title,
        'description' => $movie->description,
        'image' => asset('storage/' . $movie->img_path),
        'url' => route('movies.show', ['id' => $movie->id]),
        'genre' => $movie->category->species,
        'director' => ['@type' => 'Person', 'name' => $movie->director],
        'datePublished' => (string) $movie->release_year,
        'duration' => 'PT' . (int) $movie->duration . 'M',
        'inLanguage' => 'pl-PL',
        'offers' => [
            '@type' => 'Offer',
            'price' => number_format((float) $rvEffectivePrice, 2, '.', ''),
            'priceCurrency' => 'PLN',
            'availability' => $movie->available === 'dostępny'
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'url' => route('movies.show', ['id' => $movie->id]),
        ],
    ];

    if ($movie->opinions->count() > 0) {
        $rvSchema['review'] = $movie->opinions->map(fn ($opinion) => [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $opinion->user->first_name],
            'datePublished' => $opinion->created_at->toDateString(),
            'reviewBody' => $opinion->content,
        ])->values()->all();
    }

    $rvLabel = $movie->title . ' (' . $movie->release_year . ')';
    $rvTitle = \App\Support\Seo::title($rvLabel, ['wypożycz film online', 'film do wypożyczenia online', 'wypożycz online', 'online']);

    // Facts printed on the page, used when the synopsis alone is short.
    $rvFacts = $movie->category->species . ', ' . (int) $movie->duration . ' min, ocena '
        . rtrim(rtrim(number_format((float) $movie->rate, 2, ',', ''), '0'), ',') . '/10.';
    $rvCta = ['Wypożycz online.', 'Wypożycz film online w RentalVOD.'];
    // Title, year and director first; a synopsis too long to share the
    // snippet with them gets it to itself instead.
    $rvDescriptions = [
        \App\Support\Seo::description($rvLabel . ', reż. ' . $movie->director . '. ' . $movie->description, $rvFacts, $rvCta),
        \App\Support\Seo::description($movie->description, $rvFacts, $rvCta),
    ];
    $rvDescription = collect($rvDescriptions)->first(fn ($d) => mb_strlen($d) >= 140)
        ?? collect($rvDescriptions)->sortByDesc(fn ($d) => mb_strlen($d))->first();
@endphp

@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => $rvTitle,
    'metaDescription' => $rvDescription,
    'ogImage' => asset('storage/' . $movie->img_path),
    'ogType' => 'video.movie',
    'canonical' => route('movies.show', ['id' => $movie->id]),
    'jsonLd' => $rvSchema,
    'scripts' => [asset('js/magnification.js'), asset('js/favorite.js')],
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Filmy', 'url' => route('movies.index')],
            ['label' => $movie->category->species, 'url' => route('movies.index', ['category' => $movie->category->id])],
            ['label' => $movie->title],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.error')
        @include('layouts.errors')

        <article>
            <div class="rv-film">
                {{-- Booking: one ticket with the price, availability and the action. --}}
                <div class="rv-booking">
                    <div class="rv-booking__top">
                        <a href="{{ route('movies.index', ['category' => $movie->category->id]) }}" class="rv-film__genre">
                            {{ $movie->category->species }}
                        </a>
                        <h1 id="film-title" class="rv-film__head" style="margin-bottom: var(--rv-space-3);">{{ $movie->title }}</h1>
                        <span class="rv-status {{ $movie->available === 'dostępny' ? 'rv-status--live' : '' }}">
                            {{ ucfirst($movie->available) }}
                        </span>
                    </div>

                    <div class="rv-ticket">
                        @php $rvMoney = fn ($value) => number_format((float) $value, 2, ',', ' '); @endphp
                        <p class="rv-price {{ (!empty($movie->super_promo_price) || ($promotionsEnabled && !empty($promoPrice))) ? 'rv-price--promo' : '' }}" style="margin: 0;">
                            <span class="rv-price__amount">
                                @if (!empty($movie->super_promo_price))
                                    <del>{{ $rvMoney($movie->price_day) }} zł<span class="visually-hidden"> (cena przed obniżką)</span></del>
                                    {{ $rvMoney($movie->super_promo_price) }} zł
                                @elseif ($promotionsEnabled && !empty($promoPrice))
                                    <del>{{ $rvMoney($movie->price_day) }} zł<span class="visually-hidden"> (cena przed obniżką)</span></del>
                                    {{ $rvMoney($promoPrice) }} zł
                                @else
                                    {{ $rvMoney($movie->price_day) }} zł
                                @endif
                            </span>
                            <span class="rv-price__unit">za dzień wypożyczenia. Daty ustalisz w koszyku.</span>
                        </p>

                        @auth
                            <div class="rv-booking__actions">
                                <form action="{{ route('cart.add', ['movie_id' => $movie->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn custom-btn w-100" @disabled($rvIsAdmin)>
                                        <i class="bi bi-bag-plus" aria-hidden="true"></i>
                                        Dodaj do koszyka<span class="visually-hidden">: {{ $movie->title }}</span>
                                    </button>
                                </form>

                                <button type="button" class="btn-action heart favoriting" data-movie-id="{{ $movie->id }}"
                                        data-movie-title="{{ $movie->title }}"
                                        onclick="toggleFavorite('{{ $movie->id }}')"
                                        aria-pressed="false"
                                        aria-label="Dodaj film {{ $movie->title }} do ulubionych">
                                    <i class="bi bi-heart" id="favorite-icon-{{ $movie->id }}" aria-hidden="true"></i>
                                </button>
                            </div>

                            @if ($rvIsAdmin)
                                <p class="rv-field-hint">Konto administratora nie może wypożyczać filmów.</p>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn custom-btn">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                Zaloguj się, aby wypożyczyć<span class="visually-hidden"> film {{ $movie->title }}</span>
                            </a>
                            <p class="rv-field-hint">Nie masz konta? <a href="{{ route('register') }}">Załóż je w minutę</a>.</p>
                        @endauth
                    </div>
                </div>

                <div class="rv-stack rv-film__main" style="gap: var(--rv-space-6);">
                    <div class="rv-still rv-film__still showcase-banner">
                        <img src="{{ asset('storage/' . $movie->img_path) }}"
                             alt="Kadr z filmu {{ $movie->title }}"
                             class="product-img"
                             width="1280" height="800" fetchpriority="high">

                        <div class="showcase-actions">
                            <button type="button" class="btn-action magnification" aria-label="Powiększ kadr z filmu {{ $movie->title }}">
                                <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <section aria-labelledby="description-heading">
                        <h2 id="description-heading" class="visually-hidden">Opis</h2>
                        <p class="rv-film__lead product-description">{{ $movie->description }}</p>
                    </section>

                    <dl class="rv-facts">
                        <div><dt>Reżyser</dt><dd>{{ $movie->director }}</dd></div>
                        <div><dt>Rok premiery</dt><dd><time datetime="{{ $movie->release_year }}">{{ $movie->release_year }}</time></dd></div>
                        <div><dt>Czas trwania</dt><dd><time datetime="PT{{ (int) $movie->duration }}M">{{ $movie->duration }} min</time></dd></div>
                        <div><dt>Ocena</dt><dd><span class="rv-rating"><i class="bi bi-star-fill" aria-hidden="true"></i>{{ $movie->rate }}<span class="visually-hidden"> na 10</span></span></dd></div>
                    </dl>
                </div>

            </div>

            {{-- Opinions --}}
            <section class="rv-section" aria-labelledby="opinions-heading">
                <div class="rv-section-title">
                    <h2 id="opinions-heading">Opinie widzów</h2>
                    <span class="rv-text-muted">
                        {{ $movie->opinions->count() }}
                        {{ \App\Support\Polish::plural($movie->opinions->count(), 'opinia', 'opinie', 'opinii') }}
                    </span>
                </div>

                <div class="rv-grid-2">
                    @forelse ($movie->opinions as $opinion)
                        <article class="rv-opinion">
                            <header>
                                <h3>{{ $opinion->user->first_name }}</h3>
                                <time datetime="{{ $opinion->created_at->toIso8601String() }}">
                                    {{ $opinion->created_at->format('d.m.Y') }}
                                </time>
                            </header>
                            <p>{{ $opinion->content }}</p>
                        </article>
                    @empty
                        <div class="rv-empty">
                            <h3>Brak opinii</h3>
                            <p>Ten film nie ma jeszcze opinii. Wypożycz go i napisz pierwszą w swoim profilu.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </article>
    </main>

    <div id="imageOverlay" class="image-overlay" style="display: none;" role="dialog" aria-modal="true" aria-label="Powiększony kadr">
        <button type="button" class="close-btn" aria-label="Zamknij powiększenie">&times;</button>
        <img class="overlay-image" src="" alt="Powiększony kadr z filmu">
    </div>

    @include('layouts.footer', ['fixedBottom' => false])

</body>

</html>
