{{-- Opens an uploaded picture in the lightbox (public/js/magnification.js). A drawn cover has nothing more to show. --}}
@if ($movie->hasOwnPicture())
    <button type="button" class="btn-action magnification" aria-label="Powiększ kadr z filmu {{ $movie->title }}"
            data-picture="{{ asset('storage/' . $movie->img_path) }}" data-title="{{ $movie->title }}">
        <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
    </button>
@endif
