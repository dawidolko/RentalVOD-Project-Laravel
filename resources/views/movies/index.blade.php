@php
    // This view is rendered both by MoviesController::index and ::search.
    // The search action does not compute promotions, so default it here
    // rather than letting the template hit an undefined variable.
    $promotionsEnabled = $promotionsEnabled ?? false;
    $rvQuery = request('query');
    $rvIsSearch = filled($rvQuery);

    // Filters and sorting only reorder the same catalogue, so those URLs are
    // kept out of the index and point at the plain catalogue. Pagination alone
    // shows different films, so each page is canonical to itself.
    $rvFiltered = collect(['species', 'category', 'price_min', 'price_max', 'sort_by'])
        ->contains(fn ($key) => filled(request($key)));
    $rvPage = max(1, (int) request('page', 1));
    $rvCanonical = (! $rvFiltered && $rvPage > 1)
        ? route('movies.index', ['page' => $rvPage])
        : route('movies.index');
    $rvPageSuffix = $rvPage > 1 ? ', strona ' . $rvPage : '';

    $rvSchema = (! $rvIsSearch && $movies->count() > 0) ? [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'Filmy do wypożyczenia' . $rvPageSuffix,
        'numberOfItems' => $movies->count(),
        'itemListElement' => collect($movies->items())->values()->map(fn ($m, $i) => [
            '@type' => 'ListItem',
            'position' => ($movies->firstItem() ?? 1) + $i,
            'url' => route('movies.show', ['id' => $m->id]),
            'name' => $m->title,
        ])->all(),
    ] : null;
@endphp

@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => $rvIsSearch
        ? 'Wyniki wyszukiwania: ' . $rvQuery . ' - RentalVOD'
        : \App\Support\Seo::title('Filmy do wypożyczenia online' . $rvPageSuffix, ['katalog filmów', 'katalog']),
    'metaDescription' => $rvIsSearch
        ? 'Wyniki wyszukiwania filmów dla frazy "' . $rvQuery . '" w wypożyczalni RentalVOD.'
        : \App\Support\Seo::description(
            'Pełny katalog filmów do wypożyczenia online w RentalVOD' . $rvPageSuffix . '. Filtruj według gatunku, ceny, oceny i długości filmu.',
            '',
            ['Wybierz film i wypożycz online.']
        ),
    // Search results and filtered views carry no independent search value
    // and would create near-duplicate URLs, so keep them out of the index.
    'robots' => ($rvIsSearch || $rvFiltered) ? 'noindex, follow' : 'index, follow',
    'canonical' => $rvCanonical,
    'jsonLd' => $rvSchema,
    'styles' => $rvIsSearch ? [] : ['https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.5.1/nouislider.min.css'],
    'scripts' => array_merge(
        $rvIsSearch ? [] : ['https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.5.1/nouislider.min.js', asset('js/priceSlider.js')],
        [asset('js/magnification.js')]
    ),
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Filmy', 'url' => route('movies.index')],
            ...($rvIsSearch ? [['label' => 'Wyniki wyszukiwania']] : []),
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.errors')

        <header class="rv-page-header">
            <h1>
                @if ($rvIsSearch)
                    Wyniki wyszukiwania: „{{ $rvQuery }}”
                @else
                    Wszystkie filmy
                @endif
            </h1>
            <p>
                {{ $movies->total() }}
                {{ \App\Support\Polish::plural($movies->total(), 'film', 'filmy', 'filmów') }}
                @if ($rvIsSearch) pasuje do wyszukiwanej frazy. @else w katalogu. @endif
            </p>
        </header>

        @unless ($rvIsSearch)
            <section class="rv-section" aria-labelledby="filters-heading">
                <form action="{{ route('movies.index') }}" method="GET" class="rv-filters">
                    <fieldset>
                        <legend id="filters-heading">Filtruj katalog</legend>

                        <div class="rv-filters__grid">
                            <div>
                                <label for="species" class="form-label">Gatunek</label>
                                <select name="species" id="species" class="form-select">
                                    <option value="">Wszystkie gatunki</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->species }}" @selected(request('species') == $category->species)>
                                            {{ $category->species }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="sort_by" class="form-label">Sortuj według</label>
                                <select name="sort_by" id="sort_by" class="form-select">
                                    <option value="">Domyślnie</option>
                                    <option value="release1" @selected(request('sort_by') == 'release1')>Od najstarszego</option>
                                    <option value="release2" @selected(request('sort_by') == 'release2')>Od najnowszego</option>
                                    <option value="rate1" @selected(request('sort_by') == 'rate1')>Ocena rosnąco</option>
                                    <option value="rate2" @selected(request('sort_by') == 'rate2')>Ocena malejąco</option>
                                    <option value="length1" @selected(request('sort_by') == 'length1')>Najdłuższe</option>
                                    <option value="length2" @selected(request('sort_by') == 'length2')>Najkrótsze</option>
                                </select>
                            </div>

                            {{-- The slider writes into the hidden inputs; the number
                                 inputs are the labelled keyboard equivalent. --}}
                            <div class="rv-filters__price" role="group" aria-labelledby="price_range_label">
                                <span class="visually-hidden" id="price_range_label">Cena za dzień</span>
                                <div>
                                    <label for="price_min_input" class="form-label">Cena od (zł)</label>
                                    <input type="number" id="price_min_input" class="form-control" min="0" max="100" step="1" inputmode="numeric" value="{{ request('price_min', 0) }}">
                                </div>
                                <div>
                                    <label for="price_max_input" class="form-label">Cena do (zł)</label>
                                    <input type="number" id="price_max_input" class="form-control" min="0" max="100" step="1" inputmode="numeric" value="{{ request('price_max', 100) }}">
                                </div>
                            </div>

                            <div class="rv-filters__slider">
                                <div id="price-slider"></div>
                            </div>
                            <input type="hidden" id="price_min" name="price_min" value="{{ request('price_min', 0) }}">
                            <input type="hidden" id="price_max" name="price_max" value="{{ request('price_max', 100) }}">
                        </div>

                        <div class="rv-filters__actions">
                            <p class="rv-field-hint" id="price-range-help" aria-live="polite">
                                Cena za dzień: <span id="price-range-display">{{ request('price_min', 0) }} - {{ request('price_max', 100) }}</span> zł
                            </p>
                            <div class="rv-cluster">
                                <a href="{{ route('movies.index') }}" class="btn btn-secondary">Wyczyść filtry</a>
                                <button type="submit" class="btn custom-btn">Pokaż filmy</button>
                            </div>
                        </div>
                    </fieldset>
                </form>
            </section>
        @endunless

        <section class="rv-section rv-section--tight" aria-labelledby="results-heading">
            <h2 id="results-heading" class="visually-hidden">Lista filmów</h2>

            <div class="product-grid">
                @forelse ($movies as $movie)
                    @include('components.movie-card', ['movie' => $movie, 'promotionsEnabled' => $promotionsEnabled])
                @empty
                    <div class="rv-empty">
                        <h3>Brak wyników</h3>
                        @if ($rvIsSearch)
                            <p>Nie znaleźliśmy filmów pasujących do frazy „{{ $rvQuery }}”. Spróbuj innego słowa kluczowego lub przejrzyj cały katalog.</p>
                        @else
                            <p>Żaden film nie spełnia wybranych kryteriów. Zmień filtry lub wyczyść je, aby zobaczyć cały katalog.</p>
                        @endif
                        <a href="{{ route('movies.index') }}" class="btn custom-btn">Zobacz wszystkie filmy</a>
                    </div>
                @endforelse
            </div>

            @if ($movies->hasPages())
                <nav class="mt-5 d-flex justify-content-center" aria-label="Paginacja listy filmów">
                    {{ $movies->onEachSide(1)->links('vendor.pagination.rentalvod') }}
                </nav>
            @endif
        </section>
    </main>

    <div id="imageOverlay" class="image-overlay" style="display: none;" role="dialog" aria-modal="true" aria-label="Powiększony kadr">
        <button type="button" class="close-btn" aria-label="Zamknij powiększenie">&times;</button>
        <img class="overlay-image" src="" alt="Powiększony kadr z filmu">
    </div>

    @include('layouts.footer', ['fixedBottom' => false])

</body>

</html>
