{{--
    Two ways to choose a film on the home page: by the length of the evening
    and by the decade. Every row leads to the catalogue filtered that way.

    Expects $lengths and $decades from HomeController::index.
--}}
@php
    $rvLengthNames = ['short' => 'Do godziny', 'medium' => 'Od godziny do półtorej', 'long' => 'Ponad półtorej godziny'];
@endphp
@if ($lengths !== [])
    <div class="rv-section rv-choose">
        <section aria-labelledby="length-heading">
            <h2 id="length-heading">Ile masz czasu?</h2>
            <ul class="rv-lengths">
                @foreach ($lengths as $key => $group)
                    <li>
                        <a href="{{ route('movies.index', ['length' => $key]) }}">
                            <span class="rv-lengths__posters" aria-hidden="true">
                                @foreach ($group['films'] as $film)
                                    <x-cover :movie="$film" poster sizes="thumb" plain />
                                @endforeach
                            </span>
                            <span>
                                <span class="rv-lengths__name">{{ $rvLengthNames[$key] }}</span>
                                <span class="rv-lengths__films">{{ $group['films']->pluck('title')->join(', ') }}{{ $group['count'] > 3 ? ' i inne' : '' }}</span>
                            </span>
                            <span class="rv-lengths__count">{{ $group['count'] }} {{ \App\Support\Polish::plural($group['count'], 'film', 'filmy', 'filmów') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="decade-heading">
            <h2 id="decade-heading">Z którego okresu?</h2>
            <ul class="rv-decades">
                @foreach ($decades as $decade => $count)
                    <li>
                        <a href="{{ route('movies.index', ['decade' => $decade]) }}">
                            <span class="rv-decades__years">{{ $decade }}-{{ $decade + 9 }}</span>
                            <span>{{ $count }} {{ \App\Support\Polish::plural($count, 'film', 'filmy', 'filmów') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endif
