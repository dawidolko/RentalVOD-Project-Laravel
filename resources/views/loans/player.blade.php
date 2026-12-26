{{--
    The player of a rented film, for both qualities.

    Expects $movie. A film of the sample catalogue plays from this server
    (UsersController::recording); any other film plays from YouTube by the
    identifier in video_path.
--}}
@php
    $rvRecording = $movie->media()?->recording();
    $rvCount = $rvRecording ? ($rvRecording['seconds'] < 90 ? $rvRecording['seconds'] : (int) round($rvRecording['seconds'] / 60)) : 0;
    $rvLength = $rvCount.' '.($rvRecording && $rvRecording['seconds'] < 90
        ? \App\Support\Polish::plural($rvCount, 'sekunda', 'sekundy', 'sekund')
        : \App\Support\Polish::plural($rvCount, 'minuta', 'minuty', 'minut'));
@endphp

@if ($rvRecording)
    <div class="video-container video-container--film">
        <video controls playsinline preload="metadata" poster="{{ $movie->pictureUrl() }}" aria-label="Odtwarzacz filmu {{ $movie->title }}">
            <source src="{{ route('loans.recording', $movie) }}" type="video/mp4">
            @if ($rvRecording['captions'])
                <track kind="captions" srclang="pl" label="Polskie napisy" src="{{ route('loans.captions', $movie) }}" default>
            @endif
            Ta przeglądarka nie odtwarza filmów MP4.
        </video>
    </div>
    <div class="rv-player-note">
        <p>
            <strong>{{ $rvRecording['whole'] ? 'Cały film, '.$rvLength.'.' : 'Fragment, '.$rvLength.'.' }}</strong>
            {{ ['silent' => 'Film niemy, dlatego nagranie nie ma dźwięku.', 'muted' => 'Fragment nie ma dźwięku.', 'wordless' => 'Dźwięk oryginalny, film bez dialogów.', 'sound' => 'Dźwięk oryginalny, polskie napisy.'][$rvRecording['sound']] }}
            @if (str_starts_with($rvRecording['licence'], 'CC'))
                {{ $rvRecording['author'] }}, licencja <x-licence :name="$rvRecording['licence']" />
            @endif
        </p>
        <a href="{{ $rvRecording['source'] }}" class="btn btn-secondary">{{ $rvRecording['whole'] ? 'Źródło nagrania' : 'Cały film' }} w {{ str_contains($rvRecording['source'], 'archive.org') ? 'Internet Archive' : 'Wikimedia Commons' }}</a>
    </div>
@else
    <div class="video-container">
        @if ($movie->video_path)
            <iframe src="https://www.youtube-nocookie.com/embed/{{ $movie->video_path }}?rel=0"
                    title="Odtwarzacz filmu {{ $movie->title }}"
                    allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
        @else
            <div class="rv-empty" style="height: 100%;">
                <h2>Film niedostępny</h2>
                <p>Nagranie tego filmu nie jest w tej chwili dostępne. Skontaktuj się z obsługą, jeśli problem się powtarza.</p>
            </div>
        @endif
    </div>
@endif

<section class="rv-player-about" aria-labelledby="player-description-heading">
    <h2 id="player-description-heading">O filmie</h2>
    <p class="rv-film__lead">{{ $movie->description }}</p>
    <div class="rv-cluster">
        <a href="{{ route('user.profile') }}#loans-heading" class="btn btn-secondary">Twoje wypożyczenia</a>
        <a href="{{ route('movies.show', $movie->id) }}">Strona filmu</a>
    </div>
</section>
