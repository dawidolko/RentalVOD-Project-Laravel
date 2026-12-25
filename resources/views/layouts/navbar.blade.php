{{--
    Site header.

    Every control on the right (search, theme, points, account) is one
    .rv-hctl: the same 44px height, radius and border, so the row lines up.
    The admin links live in one dropdown that works the same in the
    desktop bar and in the collapsed mobile menu.
--}}
@include('layouts.skip-link')

@php
    $rvUser = Auth::user();
    $rvIsAdmin = $rvUser && $rvUser->role_id == 1;
@endphp

<header class="rv-header">
    <nav class="navbar navbar-expand-lg" aria-label="Nawigacja główna">
        <div class="container-fluid">
            <a class="rv-brand" href="{{ route('home') }}">
                <span class="rv-brand__mark" aria-hidden="true"><i class="bi bi-ticket-perforated-fill"></i></span>
                RentalVOD
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarScroll" aria-controls="navbarScroll" aria-expanded="false" aria-label="Rozwiń menu nawigacji">
                <span class="navbar-toggler-icon" aria-hidden="true"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarScroll">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="{{ route('movies.index') }}" id="rentalDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Wypożycz
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="rentalDropdown">
                            <li><a class="dropdown-item" href="{{ route('movies.index') }}">Cały katalog</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('movies.index', ['sort_by' => 'rate2']) }}">Najwyżej oceniane</a></li>
                            <li><a class="dropdown-item" href="{{ route('movies.index', ['sort_by' => 'rate1']) }}">Najniżej oceniane</a></li>
                            <li><a class="dropdown-item" href="{{ route('movies.index', ['sort_by' => 'length1']) }}">Najdłuższe</a></li>
                            <li><a class="dropdown-item" href="{{ route('movies.index', ['sort_by' => 'length2']) }}">Najkrótsze</a></li>
                            <li><a class="dropdown-item" href="{{ route('movies.index', ['sort_by' => 'release2']) }}">Najnowsze</a></li>
                            <li><a class="dropdown-item" href="{{ route('movies.index', ['sort_by' => 'release1']) }}">Najstarsze</a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="{{ route('movies.index') }}" id="categoriesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Gatunki
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="categoriesDropdown">
                            @foreach ($categories as $category)
                                <li><a class="dropdown-item" href="{{ route('movies.index', ['category' => $category->id]) }}">{{ $category->species }}</a></li>
                            @endforeach
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('regulamin') }}" @if (request()->routeIs('regulamin')) aria-current="page" @endif>Regulamin</a>
                    </li>

                    @if ($rvIsAdmin)
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="{{ route('admin.orders') }}" id="adminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Administracja
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="adminDropdown">
                                <li><a class="dropdown-item" href="{{ route('admin.index') }}"><i class="bi bi-speedometer2" aria-hidden="true"></i>Panel</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.orders') }}"><i class="bi bi-receipt" aria-hidden="true"></i>Wypożyczenia</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.users') }}"><i class="bi bi-people" aria-hidden="true"></i>Użytkownicy</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.movies') }}"><i class="bi bi-film" aria-hidden="true"></i>Filmy</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.settings') }}"><i class="bi bi-sliders" aria-hidden="true"></i>Ustawienia</a></li>
                            </ul>
                        </li>
                    @endif
                </ul>

                <div class="rv-header-tools">
                    {{-- The field always has a real label, so nothing depends on a toggle. --}}
                    <form action="{{ route('movies.search') }}" method="GET" class="rv-search" role="search">
                        <label for="searchInput" class="visually-hidden">Szukaj filmów</label>
                        <input type="search" class="form-control" placeholder="Szukaj filmu" name="query" id="searchInput" value="{{ request('query') }}">
                        <button class="btn custom-btn rv-search__btn" type="submit" id="searchSubmit">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span class="visually-hidden">Szukaj</span>
                        </button>
                    </form>

                    <button class="rv-hctl rv-hctl--icon" id="theme-toggle" type="button" aria-pressed="false">
                        <i class="bi bi-moon-stars" id="theme-icon" aria-hidden="true"></i>
                        <span class="visually-hidden" id="theme-toggle-text">Przełącz na tryb jasny</span>
                    </button>

                    @if ($rvUser && ! $rvIsAdmin)
                        <span class="rv-hctl rv-hctl--points" title="Punkty lojalnościowe">
                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                            {{ $rvUser->loyaltyPoints->points ?? 0 }}
                            <span class="visually-hidden">punktów lojalnościowych</span>
                        </span>
                    @endif

                    <div class="dropdown" id="navbar-user">
                        <button class="rv-hctl dropdown-toggle" type="button" id="navbarDropdownMenuAvatar" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="{{ url($rvUser ? ($rvUser->avatar ?: 'storage/img/user.png') : 'storage/img/user.png') }}"
                                 width="28" height="28" alt="">
                            @if ($rvUser)
                                <span>{{ $rvUser->first_name }}</span>
                                <span class="visually-hidden">, menu konta</span>
                            @else
                                <span>Konto</span>
                            @endif
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdownMenuAvatar">
                            @if ($rvUser)
                                <li><h2 class="dropdown-header">{{ $rvUser->first_name }} {{ $rvUser->last_name }}</h2></li>
                                <li><a class="dropdown-item" href="{{ route('user.profile') }}"><i class="bi bi-person" aria-hidden="true"></i>Mój profil</a></li>
                                @unless ($rvIsAdmin)
                                    <li><a class="dropdown-item" href="{{ route('cart.show') }}"><i class="bi bi-bag" aria-hidden="true"></i>Koszyk</a></li>
                                @endunless
                                <li><a class="dropdown-item" href="{{ route('settings') }}"><i class="bi bi-gear" aria-hidden="true"></i>Ustawienia</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="{{ route('logout') }}"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Wyloguj się</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Zaloguj się</a></li>
                                @unless (config('demo.enabled'))
                                    <li><a class="dropdown-item" href="{{ route('register') }}"><i class="bi bi-person-plus" aria-hidden="true"></i>Załóż konto</a></li>
                                @endunless
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>

@include('layouts.demo-notice')
@include('layouts.success-toast')
