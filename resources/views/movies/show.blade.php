@php
    $rvIsAdmin = Auth::check() && Auth::user()->role_id == 1;
    $rvMedia = $movie->hasOwnPicture() ? null : $movie->media();
    $rvRecording = $movie->media()?->recording();
    $rvMinutes = fn (int $seconds) => $seconds < 90 ? $seconds.' s' : round($seconds / 60).' min';

    // MovieService::priceFor: the same figure the cards show and the cart charges.
    $rvEffectivePrice = $moviePrice->price;

    // Movie schema for rich results. The star figure on the page is the
    // catalogue rating, not an average of viewer opinions (opinions carry no
    // score), so no aggregateRating is claimed; the opinions shown on the
    // page are listed as reviews instead.
    $rvSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Movie',
        'name' => $movie->title,
        'description' => $movie->description,
        'image' => $movie->shareImage() ?? asset('og-image.jpg'),
        'url' => route('movies.show', ['id' => $movie->id]),
        'genre' => $movie->category->species,
        ...array_filter([
            'alternateName' => $movie->original_title !== $movie->title ? $movie->original_title : null,
            'countryOfOrigin' => $movie->country,
        ]),
        'director' => ['@type' => 'Person', 'name' => $movie->director],
        'datePublished' => (string) $movie->release_year,
        'duration' => 'PT' . (int) $movie->duration . 'M',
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

    // The opinions of the demo are samples, so search engines are not told they are reviews.
    if ($movie->opinions->count() > 0 && ! config('demo.enabled')) {
        $rvSchema['review'] = $movie->opinions->map(fn ($opinion) => [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $opinion->user->first_name ?? 'Konto usunięte'],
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
    'ogImage' => $movie->shareImage(),
    'ogType' => 'video.movie',
    'canonical' => route('movies.show', ['id' => $movie->id]),
    'jsonLd' => $rvSchema,
    'scripts' => [\App\Support\Assets::url('js/magnification.js'), \App\Support\Assets::url('js/favorite.js')],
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
                        <h1 id="film-title">{{ $movie->title }}</h1>
                        @if ($movie->original_title && $movie->original_title !== $movie->title)
                            <p class="rv-film__original">{{ $movie->original_title }}</p>
                        @endif
                        <p class="rv-film__meta">
                            <a href="{{ route('movies.index', ['category' => $movie->category->id]) }}">{{ $movie->category->species }}</a>
                            <span class="rv-status {{ $movie->available === 'dostępny' ? 'rv-status--live' : '' }}">{{ ucfirst($movie->available) }}</span>
                        </p>
                        <dl class="rv-facts">
                            <div><dt>Reżyser</dt><dd>{{ $movie->director }}</dd></div>
                            <div><dt>Rok premiery</dt><dd><time datetime="{{ $movie->release_year }}">{{ $movie->release_year }}</time></dd></div>
                            <div><dt>Czas trwania</dt><dd><time datetime="PT{{ (int) $movie->duration }}M">{{ $movie->duration }} min</time></dd></div>
                            <div><dt>Ocena</dt><dd><span class="rv-rating"><i class="bi bi-star-fill" aria-hidden="true"></i>{{ $movie->rate }}<span class="visually-hidden"> na 10</span></span></dd></div>
                        </dl>
                    </div>

                    <div class="rv-ticket">
                        <p class="rv-price {{ $moviePrice->isPromo() ? 'rv-price--promo' : '' }}">
                            <span class="rv-price__amount">
                                @if ($moviePrice->isPromo())
                                    <del>{{ \App\Support\Polish::price($moviePrice->regular) }}<span class="visually-hidden"> (cena przed obniżką)</span></del>
                                @endif
                                {{ \App\Support\Polish::price($moviePrice->price) }}
                            </span>
                            <span class="rv-price__unit">za dzień wypożyczenia. Daty ustalisz w koszyku.</span>
                        </p>

                        @auth
                            <div class="rv-booking__actions">
                                <form action="{{ route('cart.add', ['movie_id' => $movie->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn custom-btn w-100" @disabled($rvIsAdmin || ! $movie->isAvailable())>
                                        <i class="bi bi-bag-plus" aria-hidden="true"></i>
                                        {{ $movie->isAvailable() ? 'Dodaj do koszyka' : 'Teraz niedostępny' }}<span class="visually-hidden">: {{ $movie->title }}</span></button>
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
                        @elseif (! $movie->isAvailable())
                            <a href="{{ route('movies.index', ['category' => $movie->category->id]) }}" class="btn btn-secondary">Zobacz inne filmy z tego gatunku</a>
                        @else
                            <a href="{{ route('login') }}" class="btn custom-btn">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                Zaloguj się, aby wypożyczyć<span class="visually-hidden"> film {{ $movie->title }}</span></a>
                            @unless (config('demo.enabled'))
                                <p class="rv-field-hint">Nie masz konta? <a href="{{ route('register') }}">Załóż je w minutę</a>.</p>
                            @endunless
                        @endauth

                        @if ($rvRecording)
                            <p class="rv-field-hint">
                                {{ $rvRecording['whole'] ? 'Po wypożyczeniu obejrzysz tu cały film, '.$rvMinutes($rvRecording['seconds']).'.' : 'Po wypożyczeniu obejrzysz tu fragment, '.$rvMinutes($rvRecording['seconds']).', i dostaniesz adres całego filmu.' }}
                            </p>
                        @elseif ($rvMedia)
                            <p class="rv-field-hint">W Unii Europejskiej prawa do tego filmu mogą jeszcze trwać, dlatego pokazujemy tylko plakat i zdjęcia.</p>
                        @endif
                    </div>
                </div>

                <div class="rv-stack rv-film__main" data-gallery>
                    @if ($rvMedia)
                        @foreach ($rvMedia->gallery() as $rvPicture)
                            @if ($loop->first)
                                <div class="rv-still rv-film__still">
                                    <x-cover :movie="$movie" sizes="(min-width: 80rem) 43rem, (min-width: 62em) 58vw, 100vw" eager alt="{{ $rvPicture['alt'] }}" />
                                    <button type="button" class="btn-action magnification" aria-label="Powiększ kadr: {{ $rvPicture['alt'] }}"
                                            data-picture="{{ $rvPicture['url'] }}" data-alt="{{ $rvPicture['alt'] }}">
                                        <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <ul class="rv-frames" aria-label="Plakat i kadry">
                                    <li class="rv-frames__poster">
                                        <button type="button" class="magnification" aria-label="Powiększ plakat"
                                                data-picture="{{ $rvMedia->poster() }}" data-alt="{{ $rvMedia->posterAlt() }}">
                                            <img src="{{ $rvMedia->poster(true) }}" alt="{{ $rvMedia->posterAlt() }}" width="320" height="480" decoding="async">
                                        </button>
                                    </li>
                            @else
                                    <li>
                                        <button type="button" class="magnification" aria-label="Powiększ kadr: {{ $rvPicture['alt'] }}"
                                                data-picture="{{ $rvPicture['url'] }}" data-alt="{{ $rvPicture['alt'] }}">
                                            <img src="{{ $rvPicture['small'] }}" alt="{{ $rvPicture['alt'] }}" width="640" height="400" decoding="async">
                                        </button>
                                    </li>
                            @endif
                            @if ($loop->last)
                                </ul>
                            @endif
                        @endforeach
                    @else
                        <div class="rv-still rv-film__still">
                            <x-cover :movie="$movie" sizes="(min-width: 62em) 58vw, 100vw" eager />
                            @include('layouts.magnifier', ['movie' => $movie])
                        </div>
                    @endif

                    <section aria-labelledby="description-heading">
                        <h2 id="description-heading" class="visually-hidden">Opis</h2>
                        <p class="rv-film__lead product-description">{{ $movie->description }}</p>
                        @if ($movie->starring || $movie->country)
                            <dl class="rv-film__credits">
                                @if ($movie->starring)
                                    <div><dt>Obsada</dt><dd>{{ $movie->starring }}</dd></div>
                                @endif
                                @if ($movie->country)
                                    <div><dt>Kraj</dt><dd>{{ $movie->country }}</dd></div>
                                @endif
                            </dl>
                        @endif
                    </section>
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
                @if (config('demo.enabled'))
                    <p class="rv-text-muted">Ocena, klienci i ich opinie są przykładowe, wymyślone na potrzeby wersji pokazowej.</p>
                @endif

                <div class="rv-grid-2">
                    @forelse ($movie->opinions as $opinion)
                        <article class="rv-opinion">
                            <header>
                                <x-avatar :user="$opinion->user" />
                                <h3>{{ $opinion->user->first_name ?? 'Konto usunięte' }}</h3>
                                <time datetime="{{ $opinion->created_at->toIso8601String() }}">
                                    {{ $opinion->created_at->format('d.m.Y') }}
                                </time>
                            </header>
                            <p>{{ $opinion->content }}</p>
                        </article>
                    @empty
                        <div class="rv-empty">
                            <h3>Brak opinii</h3>
                            <p>{{ config('demo.enabled') || ! $movie->isAvailable() ? 'Nikt jeszcze nie napisał o tym filmie.' : 'Ten film nie ma jeszcze opinii. Wypożycz go i napisz pierwszą w swoim profilu.' }}</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </article>

        @if ($similar->isNotEmpty())
            <section class="rv-section" aria-labelledby="similar-heading">
                <div class="rv-section-title">
                    <h2 id="similar-heading">Zobacz też</h2>
                    <a href="{{ route('movies.index', ['category' => $movie->category->id]) }}">Wszystkie z gatunku {{ $movie->category->species }}</a>
                </div>
                <div class="product-grid">
                    @foreach ($similar as $film)
                        @include('components.movie-card', ['movie' => $film])
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    @include('layouts.lightbox')

    @include('layouts.footer', ['fixedBottom' => false])

</body>

</html>
