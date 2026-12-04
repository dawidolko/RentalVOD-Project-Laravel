{{--
    TOP 10 most rented films: a ranked row of stills. The numbers are the
    real ranking, so they carry meaning rather than decoration.
--}}
<section class="rv-section" id="topMoviesSlider" aria-labelledby="top10-heading">
    <div class="rv-section-title">
        <div>
            <h2 id="top10-heading">Top 10 najczęściej wypożyczanych</h2>
            <p>Ranking liczony z wszystkich wypożyczeń w serwisie.</p>
        </div>
    </div>

    @if (empty($topMovies) || $topMovies->isEmpty())
        <div class="rv-empty">
            <h3>Brak danych do rankingu</h3>
            <p>Ranking pojawi się, gdy pierwsze filmy zostaną wypożyczone.</p>
        </div>
    @else
        <ol class="rv-rank-list">
            @foreach ($topMovies as $index => $movie)
                <li class="rv-rank">
                    <a href="{{ route('movies.show', ['id' => $movie->id]) }}">
                        <span class="rv-rank__still">
                            <img src="{{ asset('storage/' . $movie->img_path) }}" alt="" loading="lazy" decoding="async" width="640" height="400">
                        </span>
                        <span class="rv-rank__num" aria-hidden="true">{{ $index + 1 }}</span>
                        <span>
                            <span class="visually-hidden">Miejsce {{ $index + 1 }}: </span>
                            <span class="rv-rank__title">{{ $movie->title }}</span>
                            <span class="rv-rank__meta">{{ $movie->loans_count }} {{ \App\Support\Polish::plural((int) $movie->loans_count, 'wypożyczenie', 'wypożyczenia', 'wypożyczeń') }}, {{ $movie->available }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
</section>
