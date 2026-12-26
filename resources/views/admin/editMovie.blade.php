{{--
    Admin: edit one film (/admin/movies/edit/{id}).

    The fields of the inline panel on the films list on a page of their own,
    saved through admin.updateMovie (UpdateMovieRequest validates them). The
    side card shows the price customers see now, from MovieService::priceFor,
    and holds the super promotion form.
--}}
@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Edycja filmu ' . $movie->title . ' - panel administratora - RentalVOD',
    'robots' => 'noindex, nofollow',
])

@php
    $rvMoney = fn ($value) => number_format((float) $value, 2, ',', ' ');
    $rvValue = fn (string $field) => old($field, $movie->{$field});
    $rvInvalid = fn (string $field) => $errors->has($field)
        ? 'aria-invalid="true" aria-describedby="' . $field . '-error"'
        : '';
@endphp

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Filmy', 'url' => route('admin.movies')],
            ['label' => $movie->title],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.error')
        @include('layouts.errors')

        <header class="rv-page-header">
            <h1>Edycja filmu</h1>
            <p>{{ $movie->title }} ({{ $movie->release_year }}), reż. {{ $movie->director }}</p>
        </header>

        <div class="rv-admin-form">
            <form method="POST" action="{{ route('admin.updateMovie', ['id' => $movie->id]) }}"
                  enctype="multipart/form-data" class="card">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <fieldset>
                        <legend class="visually-hidden">Dane filmu</legend>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <label for="title" class="form-label">Tytuł</label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" id="title"
                                       name="title" value="{{ $rvValue('title') }}" required maxlength="255" {!! $rvInvalid('title') !!}>
                                @include('layouts.field-error', ['field' => 'title'])
                            </div>

                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Kategoria</label>
                                <select class="form-select @error('category_id') is-invalid @enderror" id="category_id"
                                        name="category_id" required {!! $rvInvalid('category_id') !!}>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected($rvValue('category_id') == $category->id)>
                                            {{ $category->species }}
                                        </option>
                                    @endforeach
                                </select>
                                @include('layouts.field-error', ['field' => 'category_id'])
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label">Opis</label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description"
                                          name="description" rows="5" required {!! $rvInvalid('description') !!}>{{ $rvValue('description') }}</textarea>
                                @include('layouts.field-error', ['field' => 'description'])
                            </div>

                            @foreach (['original_title' => ['Tytuł oryginalny (opcjonalnie)', 255, 'col-md-6'], 'country' => ['Kraj (opcjonalnie)', 100, 'col-md-6'], 'starring' => ['Obsada (opcjonalnie)', 255, 'col-12']] as $rvField => [$rvLabel, $rvLimit, $rvWidth])
                                <div class="{{ $rvWidth }}">
                                    <label for="{{ $rvField }}" class="form-label">{{ $rvLabel }}</label>
                                    <input type="text" class="form-control @error($rvField) is-invalid @enderror" id="{{ $rvField }}"
                                           name="{{ $rvField }}" value="{{ $rvValue($rvField) }}" maxlength="{{ $rvLimit }}" {!! $rvInvalid($rvField) !!}>
                                    @include('layouts.field-error', ['field' => $rvField])
                                </div>
                            @endforeach

                            <div class="col-md-6">
                                <label for="director" class="form-label">Reżyser</label>
                                <input type="text" class="form-control @error('director') is-invalid @enderror" id="director"
                                       name="director" value="{{ $rvValue('director') }}" required maxlength="100" {!! $rvInvalid('director') !!}>
                                @include('layouts.field-error', ['field' => 'director'])
                            </div>

                            <div class="col-md-6">
                                <label for="release_year" class="form-label">Rok produkcji</label>
                                <input type="number" class="form-control @error('release_year') is-invalid @enderror" id="release_year"
                                       name="release_year" min="1800" max="2155" value="{{ $rvValue('release_year') }}" required {!! $rvInvalid('release_year') !!}>
                                @include('layouts.field-error', ['field' => 'release_year'])
                            </div>

                            <div class="col-md-6">
                                <label for="duration" class="form-label">Czas filmu (minuty)</label>
                                <input type="number" class="form-control @error('duration') is-invalid @enderror" id="duration"
                                       name="duration" min="0" max="500" value="{{ $rvValue('duration') }}" required {!! $rvInvalid('duration') !!}>
                                @include('layouts.field-error', ['field' => 'duration'])
                            </div>

                            <div class="col-md-6">
                                <label for="rate" class="form-label">Ocena (0-10)</label>
                                <input type="number" step="0.1" min="0" max="10" class="form-control @error('rate') is-invalid @enderror"
                                       id="rate" name="rate" value="{{ $rvValue('rate') }}" required {!! $rvInvalid('rate') !!}>
                                @include('layouts.field-error', ['field' => 'rate'])
                            </div>

                            <div class="col-md-6">
                                <label for="video_path" class="form-label">Identyfikator filmu w YouTube</label>
                                <input type="text" class="form-control @error('video_path') is-invalid @enderror" id="video_path"
                                       name="video_path" value="{{ $rvValue('video_path') }}" @required(! $movie->media()) maxlength="255" {!! $rvInvalid('video_path') !!}>
                                @if ($movie->media()?->recording())
                                    <span class="rv-field-hint">Ten film ma własne nagranie. Pole może zostać puste.</span>
                                @endif
                                @include('layouts.field-error', ['field' => 'video_path'])
                            </div>

                            <div class="col-md-6">
                                <label for="price_day" class="form-label">Cena regularna za dzień (zł)</label>
                                <input type="number" step="0.01" min="0" class="form-control @error('price_day') is-invalid @enderror"
                                       id="price_day" name="price_day" value="{{ $rvValue('price_day') }}" required {!! $rvInvalid('price_day') !!}>
                                @include('layouts.field-error', ['field' => 'price_day'])
                            </div>

                            <div class="col-md-6">
                                <label for="available" class="form-label">Dostępność</label>
                                <select class="form-select @error('available') is-invalid @enderror" id="available"
                                        name="available" required {!! $rvInvalid('available') !!}>
                                    <option value="dostępny" @selected($rvValue('available') == 'dostępny')>Dostępny</option>
                                    <option value="niedostępny" @selected($rvValue('available') == 'niedostępny')>Niedostępny</option>
                                </select>
                                @include('layouts.field-error', ['field' => 'available'])
                            </div>

                            <div class="col-md-6">
                                <label for="img_path" class="form-label">Nowy kadr (opcjonalnie)</label>
                                <input type="file" class="form-control @error('img_path') is-invalid @enderror"
                                       id="img_path" name="img_path" accept="image/jpeg,image/png,image/webp" {!! $rvInvalid('img_path') !!}>
                                @include('layouts.field-error', ['field' => 'img_path'])
                            </div>

                            <div class="col-12 rv-cluster">
                                <button type="submit" class="btn custom-btn">Zapisz zmiany</button>
                                <a href="{{ route('admin.movies') }}" class="btn btn-secondary">Anuluj</a>
                            </div>
                        </div>
                    </fieldset>
                </div>
            </form>

            <aside class="rv-stack" aria-label="Kadr i cena filmu">
                <div class="card">
                    <x-cover :movie="$movie" class="card-img-top" />
                    <div class="card-body rv-stack">
                        <h2 class="h5 mb-0">Cena dla klientów</h2>
                        <p class="rv-price {{ $moviePrice->isPromo() ? 'rv-price--promo' : '' }} mb-0">
                            <span class="rv-price__amount">
                                @if ($moviePrice->isPromo())
                                    <del>{{ $rvMoney($moviePrice->regular) }} zł<span class="visually-hidden"> (cena przed obniżką)</span></del>
                                @endif
                                {{ $rvMoney($moviePrice->price) }} zł
                            </span>
                            <span class="rv-price__unit">za dzień, tyle samo w koszyku</span>
                        </p>
                    </div>
                </div>

                <form action="{{ route('movies.setSuperPromoPrice', ['id' => $movie->id]) }}" method="POST" class="card">
                    @csrf
                    <div class="card-body rv-stack">
                        <h2 class="h5 mb-0">Super promocja</h2>
                        <div>
                            <label for="super_promo_price" class="form-label">Cena promocyjna (zł)</label>
                            <input type="number" id="super_promo_price" name="super_promo_price"
                                   class="form-control @error('super_promo_price') is-invalid @enderror"
                                   min="0" max="{{ $movie->price_day }}" step="0.01" required
                                   value="{{ old('super_promo_price', $movie->super_promo_price ?? $movie->price_day) }}"
                                   aria-describedby="super_promo_price-hint{{ $errors->has('super_promo_price') ? ' super_promo_price-error' : '' }}"
                                   @error('super_promo_price') aria-invalid="true" @enderror>
                            <p class="rv-field-hint mb-0" id="super_promo_price-hint">Maksymalnie {{ $rvMoney($movie->price_day) }} zł.</p>
                            @include('layouts.field-error', ['field' => 'super_promo_price'])
                        </div>
                        <button type="submit" class="btn btn-primary">Ustaw promocję</button>
                    </div>
                </form>
            </aside>
        </div>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
