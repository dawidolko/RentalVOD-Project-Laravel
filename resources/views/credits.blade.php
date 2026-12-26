{{--
    Credits (/zrodla): who made every picture and recording of the sample
    catalogue, where it comes from and under which licence. Everything is read
    from database/data/films.json, the list the pages use themselves.
--}}
@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Źródła zdjęć i filmów', ['licencje i autorzy', 'autorzy']),
    'metaDescription' => \App\Support\Seo::description(
        'Skąd pochodzą plakaty, kadry i nagrania w wypożyczalni RentalVOD, kto je zrobił i na jakiej licencji są udostępnione.',
        '',
        ['Sprawdź źródło każdego pliku.']
    ),
    'canonical' => route('credits'),
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Źródła zdjęć i filmów']]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        <header class="rv-page-header">
            <h1>Źródła zdjęć i filmów</h1>
        </header>

        <div class="rv-prose">
            <p>Katalog przykładowy to {{ $films->count() }} {{ \App\Support\Polish::plural($films->count(), 'film', 'filmy', 'filmów') }}. Większość to klasyka, do której prawa autorskie w Stanach Zjednoczonych wygasły albo nigdy nie zostały zachowane. Sześć to otwarte filmy zrobione w Blenderze, na licencji Creative Commons Uznanie autorstwa. Plakaty, zdjęcia i nagrania pochodzą z Wikimedia Commons, a dwa nagrania z Internet Archive. Zdjęcia przycięliśmy i zmniejszyliśmy, a z większości filmów wycięliśmy krótkie fragmenty.</p>
            <p>W innych krajach prawa mogą trwać dłużej. Filmów, przy których w Unii Europejskiej nie mamy pewności, nie można wypożyczyć: pokazujemy tylko plakat i zdjęcia.</p>
            <p>Lata, czas trwania, kraje i obsada pochodzą z anglojęzycznej Wikipedii albo ze strony Blender Studio. Opisy napisano na potrzeby tego projektu. Oceny, ceny, klienci i ich opinie są zmyślone.</p>
            <p>Ikony to Bootstrap Icons (MIT), a kroje pisma to Big Shoulders Display i Instrument Sans (SIL Open Font License).</p>
        </div>

        <section class="rv-section" aria-labelledby="files-heading">
            <h2 id="files-heading">Pliki według filmu</h2>
            <div class="rv-sources">
                @foreach ($films as $film)
                    <article>
                        <h3>{{ $film['title'] }} <span>{{ $film['year'] }}</span></h3>
                        <ul>
                            @foreach (collect($film['pictures'])->groupBy('source') as $source => $pictures)
                                @php $rvPicture = $pictures->first(); @endphp
                                <li>
                                    <a href="{{ $source }}">{{ $rvPicture['file'] === 'poster' ? 'Plakat' : ($pictures->count() > 1 ? 'Kadry' : 'Zdjęcie') }}</a>
                                    {{ $rvPicture['author'] }}, <x-licence :name="$rvPicture['licence']" />
                                </li>
                            @endforeach
                            @isset($film['recording'])
                                <li><a href="{{ $film['recording']['source'] }}">Nagranie</a> {{ $film['recording']['author'] }}, <x-licence :name="$film['recording']['licence']" /></li>
                            @endisset
                            <li><a href="{{ $film['article'] }}">Fakty</a> @if (str_contains($film['article'], 'wikipedia.org')) Wikipedia, <x-licence name="CC BY-SA 4.0" /> @else Blender Studio @endif</li>
                        </ul>
                    </article>
                @endforeach
            </div>
        </section>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
