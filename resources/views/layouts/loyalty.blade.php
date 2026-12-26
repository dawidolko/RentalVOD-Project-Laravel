{{--
    The loyalty card on the home page: five fields, one for each ten points,
    because a paid rental gives ten and fifty pay for a film. A signed-in
    customer sees their own fields punched.
--}}
@php
    $rvCustomer = Auth::user()?->role_id == 1 ? null : Auth::user();
    $rvPoints = (int) ($rvCustomer?->loyaltyPoints->points ?? 0);
    $rvPunched = min(5, intdiv($rvPoints, 10));
    $rvMissing = (int) ceil(max(0, 50 - $rvPoints) / 10);
@endphp
<section class="rv-section rv-loyalty" aria-labelledby="loyalty-heading">
    <div class="rv-loyalty__text">
        <h2 id="loyalty-heading">Co szósty film bez opłaty</h2>
        @if ($rvCustomer && $rvPoints >= 50)
            <p>Masz {{ $rvPoints }} {{ \App\Support\Polish::plural($rvPoints, 'punkt', 'punkty', 'punktów') }}. Następny film wypożyczysz za 50 z nich, na tyle dni, ile wybierzesz.</p>
        @elseif ($rvCustomer)
            <p>Masz {{ $rvPoints }} {{ \App\Support\Polish::plural($rvPoints, 'punkt', 'punkty', 'punktów') }}. Do filmu za punkty {{ $rvMissing === 1 ? 'brakuje jeszcze jednego płatnego wypożyczenia' : 'brakuje jeszcze '.$rvMissing.' płatnych wypożyczeń' }}.</p>
        @else
            <p>Każde płatne wypożyczenie to 10 punktów. Za 50 punktów bierzesz dowolny film z katalogu, na tyle dni, ile wybierzesz.</p>
        @endif
        <div class="rv-cluster">
            @if ($rvCustomer)
                <a href="{{ route('movies.index', ['sort_by' => 'rate2']) }}" class="btn custom-btn">Wybierz film</a>
            @elseguest
                <a href="{{ route('login') }}" class="btn custom-btn">Zaloguj się i zbieraj punkty</a>
            @endif
            <a href="{{ route('regulamin') }}#rozdzial-10" class="btn btn-secondary">Zasady punktów</a>
        </div>
    </div>
    <ol class="rv-loyalty__card" @if ($rvCustomer) aria-label="Twoja karta: {{ $rvPunched }} z 5 pól" @else aria-hidden="true" @endif>
        @foreach (range(1, 5) as $rvField)
            <li @class(['is-punched' => $rvField <= $rvPunched])>
                <span class="rv-loyalty__hole">{{ $rvField * 10 }}</span>
            </li>
        @endforeach
        <li class="rv-loyalty__free"><span>Film za punkty</span></li>
    </ol>
</section>
