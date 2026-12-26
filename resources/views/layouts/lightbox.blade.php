{{-- The enlarged picture; public/js/magnification.js fills it and moves the focus in and out. The arrows and the count show only for a gallery. --}}
<dialog id="imageOverlay" class="image-overlay" aria-label="Powiększony kadr">
    <form method="dialog">
        <button class="close-btn" aria-label="Zamknij powiększenie">&times;</button>
    </form>
    <figure class="image-overlay__figure"></figure>
    <div class="image-overlay__steps" hidden>
        <button type="button" class="rv-hctl rv-hctl--icon" data-step="-1" aria-label="Poprzedni kadr"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
        <p id="imageOverlayCount" aria-live="polite"></p>
        <button type="button" class="rv-hctl rv-hctl--icon" data-step="1" aria-label="Następny kadr"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
    </div>
</dialog>
