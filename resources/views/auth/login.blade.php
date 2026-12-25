@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Logowanie - RentalVOD',
    'metaDescription' => 'Zaloguj się do swojego konta RentalVOD, aby wypożyczać filmy i korzystać z punktów lojalnościowych.',
    'robots' => 'noindex, follow',
    'canonical' => route('login'),
])

<body>
    @include('layouts.navbar')

    <main id="main-content" class="rv-page" tabindex="-1">
        <div class="rv-auth {{ config('demo.enabled') ? 'rv-auth--split' : '' }}">
            <div class="rv-stack">
                <header>
                    <h1>Zaloguj się</h1>
                    <p>Twoje wypożyczenia, punkty i koszyk czekają na koncie.</p>
                </header>

                @include('layouts.success')
                @include('layouts.errors')

                @if (config('demo.enabled'))
                    <form method="POST" action="{{ route('demo.login') }}" class="card">
                        @csrf
                        <div class="card-body rv-stack">
                            <p class="mb-0">{{ __('demo_login_text') }}</p>
                            <button class="btn custom-btn w-100" type="submit">{{ __('demo_login_button') }}</button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="rv-stack">
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="{{ route('login.authenticate') }}" class="rv-stack">
                            @csrf

                            <div>
                                <label for="email" class="form-label">Adres e-mail</label>
                                <input id="email" name="email" type="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}"
                                       autocomplete="email"
                                       required
                                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                @include('layouts.field-error', ['field' => 'email'])
                            </div>

                            <div>
                                <label for="password" class="form-label">Hasło</label>
                                <input id="password" name="password" type="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       autocomplete="current-password"
                                       required
                                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                                @include('layouts.field-error', ['field' => 'password'])
                            </div>

                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1" @checked(old('remember'))>
                                <label class="form-check-label" for="remember">Zapamiętaj mnie</label>
                            </div>

                            <button class="btn custom-btn w-100" type="submit">Zaloguj się</button>
                        </form>
                    </div>
                </div>

                @unless (config('demo.enabled'))
                    <p class="rv-auth__switch">Nie masz konta? <a href="{{ route('register') }}">Zarejestruj się</a></p>
                @endunless
            </div>
        </div>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
