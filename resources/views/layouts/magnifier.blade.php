{{-- Opens the film's picture in the lightbox (public/js/magnification.js). A drawn cover has nothing more to show. --}}
@if ($movie->pictureUrl())
    <button type="button" class="btn-action magnification" aria-label="Powiększ kadr z filmu {{ $movie->title }}"
            data-picture="{{ $movie->pictureUrl() }}" data-alt="Kadr z filmu {{ $movie->title }}">
        <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
    </button>
@endif
