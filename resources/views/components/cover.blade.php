{{--
    The picture of a film: what an administrator uploaded, the still or the
    poster of the sample catalogue (App\Support\FilmMedia), and for a film
    without any picture a plate drawn in code (App\Support\Cover).

    Expects:
      $movie  - the film
      $title, $genre - instead of the film: what a drawn plate says and the genre that gives its inks
      $poster - the upright poster instead of the wide still
      $sizes  - how wide the picture is on the page, for the browser's choice of file
      $plain  - no type on a drawn plate, for thumbnails and where the title stands beside it
      $eager  - the picture is at the top of the page
      $alt    - what the picture shows; left empty where the title stands next to it
--}}
@props(['title' => null, 'genre' => null, 'movie' => null, 'poster' => false, 'sizes' => '(min-width: 62em) 24rem, (min-width: 40em) 50vw, 100vw', 'plain' => false, 'eager' => false, 'alt' => ''])

@php
    $rvLarge = $poster ? $movie?->posterUrl() : $movie?->pictureUrl();
    $rvSmall = $poster ? $movie?->posterUrl(true) : $movie?->pictureUrl(true);
    $rvFromCatalogue = $rvLarge && ! $movie->hasOwnPicture();
@endphp

@if ($rvLarge)
    <img {{ $attributes->class(['rv-cover rv-cover--picture', 'rv-cover--poster' => $poster]) }} src="{{ $sizes === 'thumb' ? $rvSmall : $rvLarge }}"
         @if ($rvFromCatalogue && $sizes !== 'thumb') srcset="{{ $rvSmall }} {{ $poster ? 300 : 800 }}w, {{ $rvLarge }} {{ $poster ? 640 : 1600 }}w" sizes="{{ $sizes }}" @endif
         @if ($rvFromCatalogue && ! $poster) style="object-position: {{ $movie->media()->focus() }}" @endif
         alt="{{ $alt }}" width="{{ $poster ? 320 : 640 }}" height="{{ $poster ? 480 : 400 }}" decoding="async" @if ($eager) fetchpriority="high" @else loading="lazy" @endif>
@else
    @php $rvCover = \App\Support\Cover::for($title ?? $movie->title, $genre ?? $movie?->category?->species); @endphp
    <span {{ $attributes->class(['rv-cover', 'rv-cover--poster' => $poster]) }} style="background: {{ $rvCover->ground }}; --rv-cover-size: {{ $rvCover->size() }}cqi" aria-hidden="true">
        <svg viewBox="0 0 160 100" preserveAspectRatio="xMidYMid slice" focusable="false">{!! $rvCover->shapes() !!}</svg>
        @unless ($plain)
            <span class="rv-cover__type">{{ $rvCover->text }}</span>
        @endunless
    </span>
@endif
