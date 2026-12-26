@php
    // This view is rendered both by MoviesController::index and ::search.
    // The search action does not compute promotions, so default it here
    // rather than letting the template hit an undefined variable.
    $promotionsEnabled = $promotionsEnabled ?? false;
    $rvQuery = is_string(request('query')) ? trim(request('query')) : '';
    $rvIsSearch = ! isset($dearest);

    // Filters and sorting only reorder the same catalogue, so those URLs are
    // kept out of the index and point at the plain catalogue. Pagination alone
    // shows different films, so each page is canonical to itself.
    $rvFiltered = collect(['species', 'category', 'price_min', 'price_max', 'sort_by', 'length', 'decade'])
        ->contains(fn ($key) => filled(request($key)));
    $rvPage = max(1, (int) request('page', 1));
    $rvCanonical = (! $rvFiltered && $rvPage > 1)
        ? route('movies.index', ['page' => $rvPage])
        : route('movies.index');
    $rvLengthNames = ['short' => 'do godziny', 'medium' => 'od godziny do półtorej', 'long' => 'ponad półtorej godziny'];
    // What the list shows, for the heading: the genre comes from either address, by number or by name.
    $rvGenre = $genres->first(fn ($g) => filled(request('species')) ? $g->species === request('species') : (string) $g->id === (string) request('category'));
    $rvHeading = collect([
        $rvGenre?->species,
        isset($rvLengthNames[request('length')]) ? 'filmy ' . $rvLengthNames[request('length')] : null,
        preg_match('/^\d{3}0$/', (string) request('decade')) ? 'lata ' . request('decade') . '-' . ((int) request('decade') + 9) : null,
    ])->filter()->join(', ');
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
    'styles' => $rvIsSearch ? [] : [\App\Support\Assets::url('vendor/nouislider/nouislider.min.css')],
    'scripts' => array_merge(
        $rvIsSearch ? [] : [\App\Support\Assets::url('vendor/nouislider/nouislider.min.js'), \App\Support\Assets::url('js/priceSlider.js')],
        [\App\Support\Assets::url('js/magnification.js')]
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
                    {{ $rvHeading === '' ? 'Wszystkie filmy' : \Illuminate\Support\Str::ucfirst($rvHeading) }}
                @endif
            </h1>
            <p>
                {{ $movies->total() }}
                {{ \App\Support\Polish::plural($movies->total(), 'film', 'filmy', 'filmów') }}
                @if ($rvIsSearch) {{ \App\Support\Polish::plural($movies->total(), 'pasuje', 'pasują', 'pasuje') }} do wyszukiwanej frazy. @elseif ($rvFiltered) {{ \App\Support\Polish::plural($movies->total(), 'spełnia', 'spełniają', 'spełnia') }} wybrane warunki. @else w katalogu. @endif
            </p>
        </header>

        @unless ($rvIsSearch)
            @php
                $rvAmount = fn (string $key, int $default) => is_numeric(request($key)) ? min($dearest, max(0, (int) request($key))) : $default;
                [$rvMin, $rvMax] = [$rvAmount('price_min', 0), $rvAmount('price_max', $dearest)];
            @endphp
            <section class="rv-section" aria-labelledby="filters-heading">
                <form action="{{ route('movies.index') }}" method="GET" class="rv-filters">
                    <fieldset>
                        <legend id="filters-heading">Filtruj katalog</legend>

                        <div class="rv-filters__grid">
                            <div>
                                <label for="species" class="form-label">Gatunek</label>
                                <select name="species" id="species" class="form-select">
                                    <option value="">Wszystkie gatunki</option>
                                    @foreach ($genres as $category)
                                        <option value="{{ $category->species }}" @selected($rvGenre?->is($category))>
                                            {{ $category->species }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="length" class="form-label">Długość</label>
                                <select name="length" id="length" class="form-select">
                                    <option value="">Dowolna</option>
                                    @foreach ($rvLengthNames as $key => $name)
                                        <option value="{{ $key }}" @selected(request('length') === $key)>{{ \Illuminate\Support\Str::ucfirst($name) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="decade" class="form-label">Lata</label>
                                <select name="decade" id="decade" class="form-select">
                                    <option value="">Wszystkie</option>
                                    @foreach ($decades as $decade)
                                        <option value="{{ $decade }}" @selected(request('decade') === (string) $decade)>{{ $decade }}-{{ $decade + 9 }}</option>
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
                                    <input type="number" id="price_min_input" class="form-control" min="0" max="{{ $dearest }}" step="1" inputmode="numeric" value="{{ $rvMin }}">
                                </div>
                                <div>
                                    <label for="price_max_input" class="form-label">Cena do (zł)</label>
                                    <input type="number" id="price_max_input" class="form-control" min="0" max="{{ $dearest }}" step="1" inputmode="numeric" value="{{ $rvMax }}">
                                </div>
                            </div>

                            <div class="rv-filters__slider">
                                <div id="price-slider" data-max="{{ $dearest }}"></div>
                            </div>
                            <input type="hidden" id="price_min" name="price_min" value="{{ $rvMin }}">
                            <input type="hidden" id="price_max" name="price_max" value="{{ $rvMax }}">
                        </div>

                        <div class="rv-filters__actions">
                            <p class="rv-field-hint" id="price-range-help" aria-live="polite">
                                Cena za dzień: <span id="price-range-display">{{ $rvMin }} - {{ $rvMax }}</span> zł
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

    @include('layouts.lightbox')

    @include('layouts.footer', ['fixedBottom' => false])

</body>

</html>
