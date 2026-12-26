{{--
    Home page.

    Opens on the marquee: the most rented film (or, before anyone has
    rented, the first film on today's list) lit up like the sign over a
    cinema door, beside a still from it. Below: genres, the TOP 10, films by
    length and by decade, today's picks, the loyalty card and, when the
    admin's rule finds any, the recommended films.
--}}
@php
    $rvFeatured = (isset($topMovies) && $topMovies->isNotEmpty()) ? $topMovies->first() : $movies->first();
    $rvFeaturedIsTop = isset($topMovies) && $topMovies->isNotEmpty();

    // The TOP 10 shown on the page, as an ordered list for search engines.
    // It is left out until there are rentals to rank, like the list itself.
    $rvSchema = $rvFeaturedIsTop ? [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'Top 10 najczęściej wypożyczanych filmów',
        'itemListOrder' => 'https://schema.org/ItemListOrderDescending',
        'numberOfItems' => $topMovies->count(),
        'itemListElement' => $topMovies->values()->map(fn ($m, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'url' => route('movies.show', ['id' => $m->id]),
            'name' => $m->title,
        ])->all(),
    ] : null;
@endphp

@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Wypożyczalnia filmów online - filmy na wieczór | RentalVOD',
    'metaDescription' => \App\Support\Seo::description(
        'Wypożycz filmy online w RentalVOD: katalog w dobrych cenach, jakość premium, ranking TOP 10 i punkty lojalnościowe za każde wypożyczenie.'
    ),
    'canonical' => route('home'),
    'jsonLd' => $rvSchema,
    'scripts' => [\App\Support\Assets::url('js/topfive.js'), \App\Support\Assets::url('js/magnification.js')],
])

<body>
    @include('layouts.navbar')

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.errors')

        <div class="rv-intro">
            <h1>Wypożyczalnia filmów online</h1>
            <p>Wybierz film, ustal liczbę dni i oglądaj. Za każde wypożyczenie dostajesz punkty, a za 50 punktów kolejny film jest za darmo.</p>
        </div>

        @if ($rvFeatured)
            <section class="rv-marquee" aria-labelledby="marquee-heading">
                <div class="rv-marquee__sign">
                    <h2 class="rv-marquee__title" id="marquee-heading">{{ $rvFeatured->title }}</h2>
                    <p class="rv-marquee__facts">
                        @if ($rvFeaturedIsTop)
                            Najczęściej wypożyczany film w serwisie.
                        @endif
                        Reż. {{ $rvFeatured->director }}, {{ $rvFeatured->release_year }}, {{ $rvFeatured->duration }}&nbsp;min.
                        <span class="rv-rating"><i class="bi bi-star-fill" aria-hidden="true"></i>{{ $rvFeatured->rate }}<span class="visually-hidden"> na 10</span></span>
                    </p>
                    <div class="rv-cluster">
                        <a href="{{ route('movies.show', ['id' => $rvFeatured->id]) }}" class="btn custom-btn">
                            Zobacz film<span class="visually-hidden"> {{ $rvFeatured->title }}</span></a>
                        <a href="{{ route('movies.index') }}" class="btn btn-secondary">Cały katalog</a>
                    </div>
                </div>
                <div class="rv-marquee__screen">
                    <x-cover :movie="$rvFeatured" sizes="(min-width: 80rem) 42rem, (min-width: 56em) 55vw, 100vw" plain eager alt="{{ $rvFeatured->media()?->gallery()[0]['alt'] ?? '' }}" />
                </div>
            </section>
        @endif

        @include('layouts.categories')

        @include('layouts.top10')

        @include('layouts.choose')

        <section class="rv-section" aria-labelledby="rent-today-heading">
            <div class="rv-section-title">
                <div>
                    <h2 id="rent-today-heading">Wypożycz już dziś</h2>
                    <p>Sześć dostępnych tytułów, losowanych przy każdej wizycie.</p>
                </div>
                <a href="{{ route('movies.index') }}" class="btn btn-secondary">Zobacz wszystkie filmy</a>
            </div>

            <div class="product-grid">
                @forelse ($movies as $movie)
                    @include('components.movie-card', ['movie' => $movie, 'promotionsEnabled' => $promotionsEnabled])
                @empty
                    <div class="rv-empty">
                        <h3>Brak dostępnych filmów</h3>
                        <p>W tej chwili żaden film nie jest dostępny do wypożyczenia. Zajrzyj ponownie za jakiś czas.</p>
                        <a href="{{ route('movies.index') }}" class="btn custom-btn">Przeglądaj katalog</a>
                    </div>
                @endforelse
            </div>
        </section>

        @include('layouts.loyalty')

        @if (!empty($topRecommendedMovies) && count($topRecommendedMovies) > 0)
            <section class="rv-section" aria-labelledby="recommended-heading">
                <div class="rv-section-title">
                    <div>
                        <h2 id="recommended-heading">Polecane przez widzów</h2>
                        <p>Dobrze oceniane filmy, które widzowie polecają znajomym.</p>
                    </div>
                </div>

                <div class="product-grid">
                    @foreach ($topRecommendedMovies as $movie)
                        <article class="rv-film-card rv-film-card--compact">
                            <div class="rv-still"><x-cover :movie="$movie" sizes="(min-width: 62em) 24rem, (min-width: 40em) 50vw, 100vw" /></div>
                            <div class="rv-film-card__body">
                                <h3 class="rv-film-card__title">
                                    <a href="{{ route('movies.show', ['id' => $movie->id]) }}">{{ $movie->title }}</a>
                                </h3>
                                <p class="rv-film-card__facts">
                                    <span class="rv-rating"><i class="bi bi-star-fill" aria-hidden="true"></i>{{ $movie->rate }}<span class="visually-hidden"> na 10</span></span>
                                    <span>{{ $movie->recommendations_count }} {{ \App\Support\Polish::plural((int) $movie->recommendations_count, 'polecenie', 'polecenia', 'poleceń') }}</span>
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    @include('layouts.lightbox')

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
