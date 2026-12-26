{{--
    Genre strip on the home page: a still from a film of the genre with the
    name under it. The strip scrolls natively (touch, trackpad, keyboard via
    the links); the two buttons are a convenience wired up by
    public/js/topfive.js.
--}}
<section class="rv-section" id="unique-categories" aria-labelledby="categories-heading">
    <div class="rv-section-title">
        <h2 id="categories-heading">Gatunki</h2>
        @unless ($genres->isEmpty())
            <div class="rv-scroll-controls">
                <button type="button" class="rv-hctl rv-hctl--icon" data-scroll="#genres-list" data-by="-1" aria-label="Przewiń gatunki w lewo">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="rv-hctl rv-hctl--icon" data-scroll="#genres-list" data-by="1" aria-label="Przewiń gatunki w prawo">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        @endunless
    </div>

    @if ($genres->isEmpty())
        <div class="rv-empty">
            <h3>Brak gatunków</h3>
            <p>Gatunki pojawią się razem z pierwszym filmem w katalogu.</p>
        </div>
    @else
        <div class="unique-slider-container" id="genres-list">
            @foreach ($genres as $category)
                <a href="{{ route('movies.index', ['category' => $category->id]) }}" class="unique-frame">
                    @if ($genreMovies->has($category->id))
                        <x-cover :movie="$genreMovies[$category->id]" sizes="13rem" />
                    @else
                        <x-cover :title="$category->species" :genre="$category->species" plain />
                    @endif
                    <span class="unique-frame__name">{{ $category->species }}
                        <span class="unique-frame__count">{{ $category->movies_count }} {{ \App\Support\Polish::plural((int) $category->movies_count, 'film', 'filmy', 'filmów') }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</section>
