{{--
    Admin: edit one user (/admin/users/edit/{id}).

    The same fields as the inline panel on the users list, on a page of their
    own. Posts to admin.updateUser (UpdateUserRequest validates it); errors
    come back next to each field with the typed values kept. Autocomplete is
    off: the admin edits someone else's details, not their own.
--}}
@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Edycja użytkownika ' . $user->first_name . ' ' . $user->last_name . ' - panel administratora - RentalVOD',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Użytkownicy', 'url' => route('admin.users')],
            ['label' => $user->first_name . ' ' . $user->last_name],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.error')
        @include('layouts.errors')

        <header class="rv-page-header">
            <h1>Edycja użytkownika</h1>
            <div class="rv-who"><x-avatar :user="$user" /><p>{{ $user->fullName() }}, {{ $user->email }}</p></div>
        </header>

        <div class="rv-admin-form">
            <form action="{{ route('admin.updateUser', ['id' => $user->id]) }}" method="POST" class="card">
                @csrf
                <div class="card-body">
                    <fieldset>
                        <legend class="visually-hidden">Dane użytkownika</legend>

                        <div class="row g-4">
                            @foreach ([
                                ['first_name', 'Imię', 'text'],
                                ['last_name', 'Nazwisko', 'text'],
                                ['email', 'E-mail', 'email'],
                                ['address', 'Adres', 'text'],
                            ] as [$rvField, $rvLabel, $rvType])
                                <div class="col-md-6">
                                    <label for="{{ $rvField }}" class="form-label">{{ $rvLabel }}</label>
                                    <input type="{{ $rvType }}" id="{{ $rvField }}" name="{{ $rvField }}"
                                           class="form-control @error($rvField) is-invalid @enderror"
                                           value="{{ old($rvField, $user->{$rvField}) }}"
                                           autocomplete="off" required
                                           @error($rvField) aria-invalid="true" aria-describedby="{{ $rvField }}-error" @enderror>
                                    @include('layouts.field-error', ['field' => $rvField])
                                </div>
                            @endforeach

                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="admin" name="admin"
                                           @checked($errors->any() ? old('admin') : $user->isAdmin())>
                                    <label class="form-check-label" for="admin">Konto administratora</label>
                                </div>
                            </div>

                            <div class="col-12 rv-cluster">
                                <button type="submit" class="btn custom-btn">Zapisz zmiany</button>
                                <a href="{{ route('admin.users') }}" class="btn btn-secondary">Anuluj</a>
                            </div>
                        </div>
                    </fieldset>
                </div>
            </form>

            <aside class="card" aria-labelledby="user-side-heading">
                <div class="card-body rv-stack">
                    <h2 id="user-side-heading" class="h5 mb-0">Konto</h2>
                    <dl class="rv-facts mb-0">
                        <div>
                            <dt>Numer konta</dt>
                            <dd>{{ $user->id }}</dd>
                        </div>
                        <div>
                            <dt>Rola</dt>
                            <dd>{{ $user->isAdmin() ? 'Administrator' : 'Klient' }}</dd>
                        </div>
                    </dl>
                    <a href="{{ route('admin.userOrders', $user->id) }}" class="btn btn-secondary">
                        Zamówienia użytkownika
                    </a>
                </div>
            </aside>
        </div>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
