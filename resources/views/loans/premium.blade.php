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
                <p class="mb-0"><span class="rv-premium-tag"><i class="bi bi-gem" aria-hidden="true"></i>Jakość premium</span></p>

                <div class="video-container">
                    @if ($movie->video_path)
                        <iframe src="https://www.youtube-nocookie.com/embed/{{ $movie->video_path }}?rel=0"
                                title="Odtwarzacz filmu {{ $movie->title }} w jakości premium"
                                allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                    @else
                        <div class="rv-empty" style="height: 100%;">
                            <h2>Film niedostępny</h2>
                            <p>Nagranie tego filmu nie jest w tej chwili dostępne. Skontaktuj się z obsługą, jeśli problem się powtarza.</p>
                        </div>
                    @endif
                </div>

                <section aria-labelledby="premium-description-heading">
                    <h2 id="premium-description-heading">Opis</h2>
                    <p class="rv-film__lead">{{ $movie->description }}</p>
                </section>
        </article>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])
</body>

</html>
