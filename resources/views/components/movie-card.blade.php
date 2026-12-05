{{--
    Film card used by the home page and the catalogue.

    A widescreen still, the genre and title, three facts, and a ticket stub
    that holds the price and the action. The stub is the last flex child,
    so every card in a grid row ends on the same line.

    Expects:
      $movie             - Movie model with its category relation loaded
      $promotionsEnabled - bool (optional, no longer read: the price comes from
                           $movie->currentPrice(), MovieService::priceFor)

    The .showcase-banner / .product-img / .btn-action.magnification hooks
    are what public/js/magnification.js looks for.
--}}
@php
    $rvMoney = fn ($value) => number_format((float) $value, 2, ',', ' ');
    // Same price the film page shows and the cart charges.
    $rvPrice = $movie->currentPrice();
    $rvIsPromo = $rvPrice->isPromo();
@endphp

<article class="rv-film-card">
    <div class="rv-still showcase-banner">
        <img src="{{ asset('storage/' . $movie->img_path) }}"
             alt="Kadr z filmu {{ $movie->title }}"
             class="product-img"
             loading="lazy" decoding="async" width="640" height="400">

        <div class="showcase-actions">
            <button type="button" class="btn-action magnification" aria-label="Powiększ kadr z filmu {{ $movie->title }}">
                <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="rv-film-card__body">
        <a href="{{ route('movies.index', ['category' => $movie->category->id]) }}" class="rv-film-card__genre">
            {{ $movie->category->species }}
        </a>

        <h3 class="rv-film-card__title">
            <a href="{{ route('movies.show', ['id' => $movie->id]) }}">{{ $movie->title }}</a>
        </h3>

        <p class="rv-film-card__facts">
            <span>{{ $movie->director }}</span>
            <span><time datetime="{{ $movie->release_year }}">{{ $movie->release_year }}</time></span>
            <span class="rv-rating">
                <i class="bi bi-star-fill" aria-hidden="true"></i>{{ $movie->rate }}<span class="visually-hidden"> na 10</span>
            </span>
        </p>
    </div>

    <div class="rv-ticket">
        <p class="rv-price {{ $rvIsPromo ? 'rv-price--promo' : '' }}" style="margin: 0;">
            <span class="rv-price__amount">
                @if ($rvIsPromo)
                    <del>{{ $rvMoney($rvPrice->regular) }} zł<span class="visually-hidden"> (cena przed obniżką)</span></del>
                @endif
                {{ $rvMoney($rvPrice->price) }} zł
            </span>
            <span class="rv-price__unit">za dzień</span>
        </p>

        <a href="{{ route('movies.show', ['id' => $movie->id]) }}" class="btn custom-btn">
            Szczegóły<span class="visually-hidden"> filmu {{ $movie->title }}</span>
        </a>
    </div>
</article>
