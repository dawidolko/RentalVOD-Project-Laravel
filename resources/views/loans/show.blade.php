@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Oglądaj: ' . $movie->title . ' - RentalVOD',
    'metaDescription' => 'Odtwarzacz wypożyczonego filmu ' . $movie->title . ' w serwisie RentalVOD.',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Mój profil', 'url' => route('user.profile')],
            ['label' => $movie->title],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        <article class="rv-stack" style="gap: 0;">
                <h1>{{ $movie->title }}</h1>

                @include('loans.player')
        </article>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
