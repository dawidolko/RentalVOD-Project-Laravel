{{--
    Shared document head.

    Every view includes this with at least a $pageTitle. Optional variables
    a view may pass to control SEO without changing any controller:
      $pageTitle       - <title> text (required, existing contract)
      $metaDescription - meta description; falls back to the site default
      $ogImage         - absolute or storage-relative social image
      $ogImageAlt      - what the social image shows, for a page with its own image
      $ogType          - Open Graph type, defaults to "website"
      $canonical       - canonical URL, defaults to the current URL
      $robots          - robots directive, defaults to "index, follow"
      $jsonLd          - array or array-of-arrays rendered as JSON-LD through
                         App\Support\Seo::jsonLd, which escapes </script>
      $styles          - extra stylesheet URLs for this page
      $scripts         - extra deferred script URLs for this page
      $csrfMeta        - set to true to print the csrf-token meta tag
--}}
@php
    $rvTitle = $pageTitle ?? 'RentalVOD';
    $rvDescription = $metaDescription
        ?? 'RentalVOD - wypożyczalnia filmów online. Wypożycz filmy w dobrej cenie, oglądaj w jakości premium i zbieraj punkty lojalnościowe.';
    $rvCanonical = $canonical ?? url()->current();
    $rvImage = $ogImage ?? asset('og-image.jpg');
    $rvImageAlt = $ogImageAlt ?? (isset($ogImage) ? $rvTitle : 'Katalog RentalVOD: trzy filmy z narysowanymi okładkami, ceną za dzień i oceną');
    $rvOgType = $ogType ?? 'website';
    $rvRobots = config('demo.enabled') && ! config('demo.index') ? 'noindex, nofollow' : ($robots ?? 'index, follow');
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Primary SEO --}}
    <title>{{ $rvTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($rvDescription), 160) }}">
    <meta name="robots" content="{{ $rvRobots }}">
    <link rel="canonical" href="{{ $rvCanonical }}">
    <meta name="theme-color" content="#140f18" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#f6f3f6" media="(prefers-color-scheme: light)">

    {{-- Open Graph --}}
    <meta property="og:site_name" content="RentalVOD">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:type" content="{{ $rvOgType }}">
    <meta property="og:title" content="{{ $rvTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($rvDescription), 200) }}">
    <meta property="og:url" content="{{ $rvCanonical }}">
    <meta property="og:image" content="{{ $rvImage }}">
    @empty($ogImage)
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endempty
    <meta property="og:image:alt" content="{{ $rvImageAlt }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $rvTitle }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($rvDescription), 200) }}">
    <meta name="twitter:image" content="{{ $rvImage }}">
    <meta name="twitter:image:alt" content="{{ $rvImageAlt }}">

    <link rel="icon" href="{{ asset('storage/img/logo.webp') }}" type="image/webp">

    {{-- Fonts are self-hosted (public/fonts); only the body face is
         preloaded because it paints the first text. --}}
    <link rel="preload" href="{{ asset('fonts/instrument-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/big-shoulders-display-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/fonts.css') }}">
    {{-- Bootstrap Icons 1.11.3, self-hosted (MIT, public/vendor/bootstrap-icons). --}}
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    {{-- Bootstrap first, then the design system so its tokens win. --}}
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/design-system.css') }}">

    {{-- Per-page assets a view passes in, e.g. ['styles' => [...]]. --}}
    @foreach ($styles ?? [] as $rvStyle)
        <link rel="stylesheet" href="{{ $rvStyle }}">
    @endforeach
    @foreach ($scripts ?? [] as $rvScript)
        <script defer src="{{ $rvScript }}"></script>
    @endforeach
    @isset($csrfMeta)
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endisset

    <script defer src="{{ \App\Support\Assets::url('js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ \App\Support\Assets::url('js/theme.js') }}"></script>

    {{-- Organisation / WebSite structured data on every page. --}}
    <script type="application/ld+json">
        {!! \App\Support\Seo::jsonLd([
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Organization',
                    '@id' => url('/') . '#organization',
                    'name' => 'RentalVOD',
                    'url' => url('/'),
                    'logo' => asset('storage/img/logo.webp'),
                    'email' => config('demo.enabled') ? null : 'rentalVOD@contact.com',
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'name' => 'RentalVOD',
                    'url' => url('/'),
                    'inLanguage' => 'pl-PL',
                    'publisher' => ['@id' => url('/') . '#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => [
                            '@type' => 'EntryPoint',
                            'urlTemplate' => route('movies.search') . '?query={search_term_string}',
                        ],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ]) !!}
    </script>

    {{-- Per-page structured data supplied by the including view. --}}
    @isset($jsonLd)
        @foreach ((array_is_list($jsonLd) ? $jsonLd : [$jsonLd]) as $rvSchema)
            <script type="application/ld+json">
                {!! \App\Support\Seo::jsonLd($rvSchema) !!}
            </script>
        @endforeach
    @endisset
    <script src="{{ \App\Support\Assets::url('a11y/a11y-panel.js') }}" data-accent="#b3122a" defer></script>
</head>
