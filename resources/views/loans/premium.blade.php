@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Jakość premium: ' . $movie->title . ' - RentalVOD',
    'metaDescription' => 'Odtwarzacz filmu ' . $movie->title . ' w jakości premium w serwisie RentalVOD.',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Mój profil', 'url' => route('user.profile')],
            ['label' => $movie->title . ' (premium)'],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        <article class="rv-stack" style="gap: 0;">
                <h1>{{ $movie->title }}</h1>
                <p class="mb-0"><span class="rv-premium-tag"><i class="bi bi-gem" aria-hidden="true"></i>Jakość premium</span>
                    @if ($movie->media()?->recording())
                        <span class="rv-field-hint">W katalogu przykładowym nagranie jest to samo w obu jakościach.</span>
                    @endif
                </p>

                @include('loans.player')
        </article>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
