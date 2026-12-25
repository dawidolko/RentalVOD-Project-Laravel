{{--
    The cover of a film or the tile of a genre (App\Support\Cover).

    Expects:
      $title - what the plate says
      $genre - the genre that gives the inks and the figure
      $movie - instead of both: the film, whose uploaded picture wins over the plate
      $plain - no type on the plate, for thumbnails and where the title stands beside it
      $eager - the picture is at the top of the page

    The type repeats a heading or a link that stands next to the plate, so the
    whole plate is hidden from screen readers.
--}}
@props(['title' => null, 'genre' => null, 'movie' => null, 'plain' => false, 'eager' => false])

@if ($movie?->hasOwnPicture())
    <img {{ $attributes->class('rv-cover rv-cover--picture') }} src="{{ asset('storage/' . $movie->img_path) }}" alt="" width="640" height="400" decoding="async" @if ($eager) fetchpriority="high" @else loading="lazy" @endif>
@else
    @php $rvCover = \App\Support\Cover::for($title ?? $movie->title, $genre ?? $movie?->category?->species); @endphp
    <span {{ $attributes->class('rv-cover') }} style="background: {{ $rvCover->ground }}; --rv-cover-size: {{ $rvCover->size() }}cqi" aria-hidden="true">
        <svg viewBox="0 0 160 100" preserveAspectRatio="xMidYMid slice" focusable="false">{!! $rvCover->shapes() !!}</svg>
        @unless ($plain)
            <span class="rv-cover__type">{{ $rvCover->text }}</span>
        @endunless
    </span>
@endif
