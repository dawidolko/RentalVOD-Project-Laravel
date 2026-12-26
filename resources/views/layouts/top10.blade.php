{{--
    TOP 10 most rented films: a ranked row of posters. The numbers are the
    real ranking, so they carry meaning rather than decoration.
--}}
<section class="rv-section" id="topMoviesSlider" aria-labelledby="top10-heading">
    <div class="rv-section-title">
        <div>
            <h2 id="top10-heading">Top 10 najczęściej wypożyczanych</h2>
            <p>Ranking liczony z wszystkich wypożyczeń w serwisie.</p>
        </div>
        @unless (empty($topMovies) || $topMovies->isEmpty())
            <div class="rv-scroll-controls">
                <button type="button" class="rv-hctl rv-hctl--icon" data-scroll="#top10-list" data-by="-1" aria-label="Przewiń ranking w lewo">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="rv-hctl rv-hctl--icon" data-scroll="#top10-list" data-by="1" aria-label="Przewiń ranking w prawo">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        @endunless
    </div>

    @if (empty($topMovies) || $topMovies->isEmpty())
        <div class="rv-empty">
            <h3>Brak danych do rankingu</h3>
            <p>Ranking pojawi się, gdy pierwsze filmy zostaną wypożyczone.</p>
        </div>
    @else
        <ol class="rv-rank-list" id="top10-list">
            @foreach ($topMovies as $index => $movie)
                <li class="rv-rank">
                    <a href="{{ route('movies.show', ['id' => $movie->id]) }}">
                        <span class="rv-rank__still"><x-cover :movie="$movie" poster sizes="11rem" /></span>
                        <span class="rv-rank__num" aria-hidden="true">{{ $index + 1 }}</span>
                        <span>
                            <span class="visually-hidden">Miejsce {{ $index + 1 }}: </span>
                            <span class="rv-rank__title">{{ $movie->title }}</span>
                            <span class="rv-rank__meta">{{ $movie->loans_count }} {{ \App\Support\Polish::plural((int) $movie->loans_count, 'wypożyczenie', 'wypożyczenia', 'wypożyczeń') }}@unless ($movie->isAvailable()), teraz niedostępny @endunless</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
</section>
