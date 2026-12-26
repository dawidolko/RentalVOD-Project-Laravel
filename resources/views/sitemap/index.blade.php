<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('home') }}</loc>
        @if ($catalogueUpdated)
            <lastmod>{{ $catalogueUpdated->toAtomString() }}</lastmod>
        @endif
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>{{ route('movies.index') }}</loc>
        @if ($catalogueUpdated)
            <lastmod>{{ $catalogueUpdated->toAtomString() }}</lastmod>
        @endif
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc>{{ route('regulamin') }}</loc>
        <lastmod>{{ $termsUpdated->toAtomString() }}</lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
    <url>
        <loc>{{ route('credits') }}</loc>
        <lastmod>{{ $creditsUpdated->toAtomString() }}</lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.2</priority>
    </url>
    @foreach ($movies as $movie)
        <url>
            <loc>{{ route('movies.show', ['id' => $movie->id]) }}</loc>
            @if ($movie->lastmod)
                <lastmod>{{ $movie->lastmod->toAtomString() }}</lastmod>
            @endif
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
        </url>
    @endforeach
</urlset>
