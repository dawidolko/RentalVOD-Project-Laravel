{{--
    Film card used by the home page and the catalogue.

    The cover, the title, three facts, and a ticket stub that holds the price
    and the action. The stub is the last flex child, so every card in a grid
    row ends on the same line. The title's link covers the whole card; the
    genre link and the magnifier stay above it.

    Expects:
      $movie             - Movie model with its category relation loaded
      $promotionsEnabled - bool (optional, no longer read: the price comes from
                           $movie->currentPrice(), MovieService::priceFor)
--}}
@php
    // Same price the film page shows and the cart charges.
    $rvPrice = $movie->currentPrice();
    $rvIsPromo = $rvPrice->isPromo();
@endphp

<article class="rv-film-card">
    <div class="rv-still">
        <x-cover :movie="$movie" />
        @include('layouts.magnifier', ['movie' => $movie])
    </div>

    <div class="rv-film-card__body">
        <h3 class="rv-film-card__title">
            <a href="{{ route('movies.show', ['id' => $movie->id]) }}">{{ $movie->title }}</a>
        </h3>

        <p class="rv-film-card__facts">
            <a href="{{ route('movies.index', ['category' => $movie->category->id]) }}" class="rv-film-card__genre">{{ $movie->category->species }}</a>
            <span><time datetime="{{ $movie->release_year }}">{{ $movie->release_year }}</time></span>
            <span>reż. {{ $movie->director }}</span>
        </p>
    </div>

    <div class="rv-ticket">
        @if ($movie->isAvailable())
        <p class="rv-price {{ $rvIsPromo ? 'rv-price--promo' : '' }}">
            <span class="rv-price__amount">
                @if ($rvIsPromo)
                    <del>{{ \App\Support\Polish::price($rvPrice->regular) }}<span class="visually-hidden"> (cena przed obniżką)</span></del>
                @endif
                {{ \App\Support\Polish::price($rvPrice->price) }}
            </span>
            <span class="rv-price__unit">za dzień</span>
        </p>
        @else
        <p class="rv-ticket__off">Teraz niedostępny</p>
        @endif

        <span class="rv-rating">
            <i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">Ocena </span>{{ $movie->rate }}<span class="visually-hidden"> na 10</span>
        </span>
    </div>
</article>
