{{--
    Site footer. $fixedBottom is still accepted for the views that pass it,
    but the body is a flex column, so the footer sits at the bottom of a
    short page without being fixed over the content.
--}}
<footer class="rv-footer">
    <div class="rv-footer__inner">
        <div class="rv-stack" style="gap: var(--rv-space-2);">
            <a class="rv-brand" href="{{ route('home') }}">
                <span class="rv-brand__mark" aria-hidden="true"><i class="bi bi-ticket-perforated-fill"></i></span>
                RentalVOD
            </a>
            <p>&copy; {{ __('name_page') }}, <time datetime="2024">2024</time>. Projekt studencki.</p>
        </div>

        <nav aria-label="Stopka">
            <ul>
                <li><a class="rv-hctl" href="{{ route('movies.index') }}">Katalog</a></li>
                <li><a class="rv-hctl" href="{{ route('regulamin') }}">Regulamin</a></li>
                @unless (config('demo.enabled'))
                <li>
                    <a class="rv-hctl" href="mailto:rentalVOD@contact.com">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        rentalVOD@contact.com
                    </a>
                </li>
                @endunless
            </ul>
        </nav>
    </div>
</footer>

<script>
    window.addEventListener('load', function () {
        // Bootstrap toasts are opt-in; show any that the server rendered.
        if (typeof bootstrap === 'undefined') {
            return;
        }
        document.querySelectorAll('.toast').forEach(function (toastEl) {
            new bootstrap.Toast(toastEl).show();
        });
    });
</script>
