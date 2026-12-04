{{--
    Genre strip on the home page. The strip scrolls natively (touch,
    trackpad, keyboard via the links); the two buttons are a convenience
    wired up by public/js/topfive.js.
--}}
<section class="rv-section" id="unique-categories" aria-labelledby="categories-heading">
    <div class="rv-section-title">
        <h2 id="categories-heading">Gatunki</h2>
        @unless ($categories->isEmpty())
            <div class="rv-scroll-controls">
                <button type="button" class="rv-hctl rv-hctl--icon unique-scroll-left" aria-label="Przewiń gatunki w lewo">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="rv-hctl rv-hctl--icon unique-scroll-right" aria-label="Przewiń gatunki w prawo">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        @endunless
    </div>

    @if ($categories->isEmpty())
        <div class="rv-empty">
            <h3>Brak gatunków</h3>
            <p>Nie dodano jeszcze żadnych gatunków filmów.</p>
        </div>
    @else
        <div class="unique-slider-container">
            @foreach ($categories as $category)
                <a href="{{ route('movies.index', ['category' => $category->id]) }}" class="unique-frame">
                    {{-- The name is text in the overlay, so the image is decorative. --}}
                    <img src="{{ asset('storage/img/categories/' . $category->species . '.webp') }}" alt="" loading="lazy" decoding="async" width="208" height="130">
                    <span class="unique-overlay">{{ $category->species }}</span>
                </a>
            @endforeach
        </div>
    @endif
</section>
