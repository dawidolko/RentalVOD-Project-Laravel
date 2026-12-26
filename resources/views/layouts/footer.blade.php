{{--
    Site footer: the catalogue, the account, the rules and the project behind
    the site. $fixedBottom is still accepted for the views that pass it, but
    the body is a flex column, so the footer sits at the bottom of a short
    page without being fixed over the content.
--}}
<footer class="rv-footer">
    <div class="rv-footer__inner">
        <div class="rv-footer__about">
            <a class="rv-brand" href="{{ route('home') }}">
                <span class="rv-brand__mark" aria-hidden="true"><i class="bi bi-ticket-perforated-fill"></i></span>
                RentalVOD
            </a>
            <p>Filmy online na dni, z punktami za każde wypożyczenie. Projekt studencki: płatności są symulowane.</p>
        </div>

        <nav class="rv-footer__links" aria-label="Stopka">
            <div>
                <h2>Katalog</h2>
                <ul>
                    <li><a href="{{ route('movies.index') }}">Wszystkie filmy</a></li>
                    <li><a href="{{ route('movies.index', ['sort_by' => 'rate2']) }}">Najwyżej oceniane</a></li>
                    <li><a href="{{ route('movies.index', ['length' => 'short']) }}">Filmy do godziny</a></li>
                    <li><a href="{{ route('home') }}#topMoviesSlider">Top 10</a></li>
                </ul>
            </div>
            <div>
                <h2>Konto</h2>
                <ul>
                    @auth
                        <li><a href="{{ route('user.profile') }}">Mój profil</a></li>
                        @if (Auth::user()->role_id != 1)
                            <li><a href="{{ route('cart.show') }}">Koszyk</a></li>
                        @else
                            <li><a href="{{ route('admin.index') }}">Panel administratora</a></li>
                        @endif
                        <li><a href="{{ route('settings') }}">Ustawienia</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Zaloguj się</a></li>
                        @unless (config('demo.enabled'))
                            <li><a href="{{ route('register') }}">Załóż konto</a></li>
                        @endunless
                    @endauth
                    <li><a href="{{ route('regulamin') }}#rozdzial-10">Punkty za filmy</a></li>
                </ul>
            </div>
            <div>
                <h2>Zasady</h2>
                <ul>
                    <li><a href="{{ route('regulamin') }}">Regulamin</a></li>
                    <li><a href="{{ route('credits') }}">Źródła zdjęć i filmów</a></li>
                    @unless (config('demo.enabled'))
                        <li><a href="mailto:rentalVOD@contact.com">rentalVOD@contact.com</a></li>
                    @endunless
                </ul>
            </div>
            <div>
                <h2>Projekt</h2>
                <ul>
                    <li><a href="https://github.com/dawidolko/RentalVOD-Project-Laravel">Kod na GitHubie</a></li>
                    <li><a href="https://www.youtube.com/watch?v=uPIp8MLDDec">Film o projekcie</a></li>
                    <li><a href="https://github.com/sponsors/dawidolko">Wesprzyj: GitHub Sponsors</a></li>
                    <li><a href="https://buycoffee.to/dawidolko">Wesprzyj: buycoffee.to</a></li>
                </ul>
            </div>
        </nav>

        <p class="rv-footer__legal">&copy; <time datetime="2024">2024</time>-{{ now()->year }} <a href="https://dawidolko.pl">Dawid Olko</a>. Kod jest dostępny na licencji MIT.</p>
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
