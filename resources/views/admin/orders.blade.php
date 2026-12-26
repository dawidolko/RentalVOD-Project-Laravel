{{-- The orders of the panel. The chart reads the themed colours, so it matches light and dark mode, and does not
     move for a visitor who asked for less motion. --}}
@include('layouts.html')
@include('layouts.head', [
    'pageTitle' => 'Wszystkie wypożyczenia - panel administratora - RentalVOD',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <div class="rv-page">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Wypożyczenia'],
        ]])
    </div>

    <main id="main-content" class="rv-page" tabindex="-1">
        @include('layouts.success')
        @include('layouts.error')
        @include('layouts.errors')

        <header class="rv-page-header">
            <h1>Wszystkie wypożyczenia</h1>
            <p>Lista zamówień złożonych przez użytkowników serwisu.</p>
        </header>

        <section class="rv-section" aria-labelledby="chart-heading">
            <h2 id="chart-heading">Rozkład cen zamówień</h2>
            <div class="card">
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="priceHistogram"
                                role="img"
                                aria-label="Wykres słupkowy przedstawiający ceny kolejnych zamówień na bieżącej stronie. Dokładne wartości znajdują się w tabeli poniżej."></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section class="rv-section" aria-labelledby="orders-heading">
            <h2 id="orders-heading">Lista zamówień</h2>

            @if ($loans->isEmpty())
                <div class="rv-empty">
                    <h3>Brak zamówień</h3>
                    <p>Nikt jeszcze nie złożył zamówienia w serwisie.</p>
                </div>
            @else
                <div class="table-responsive rv-table-stack" tabindex="0">
                    <table class="table table-hover">
                        <caption>Wypożyczenia wraz z ceną, użytkownikiem, okresem i statusem.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Film</th>
                                <th scope="col">Klient</th>
                                <th scope="col">Od</th>
                                <th scope="col">Do</th>
                                <th scope="col">Cena</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                @foreach ($loan->movies as $movie)
                                    <tr>
                                        <th scope="row" class="rv-row-title">
                                            <span class="rv-who"><x-cover :movie="$movie" plain sizes="thumb" class="rv-thumb" />{{ $movie->title }}</span>
                                        </th>
                                        <td data-label="Klient" class="rv-row-wide">
                                            <span class="rv-who"><x-avatar :user="$loan->user" size="sm" />{{ $loan->user->email ?? 'Konto usunięte' }}</span>
                                        </td>
                                        <td data-label="Od" class="rv-num">
                                            <time datetime="{{ \Carbon\Carbon::parse($loan->start)->toDateString() }}">
                                                {{ \Carbon\Carbon::parse($loan->start)->format('d.m.Y') }}
                                            </time>
                                        </td>
                                        <td data-label="Do" class="rv-num">
                                            <time datetime="{{ \Carbon\Carbon::parse($loan->end)->toDateString() }}">
                                                {{ \Carbon\Carbon::parse($loan->end)->format('d.m.Y') }}
                                            </time>
                                        </td>
                                        <td class="rv-num" data-label="Cena">{{ \App\Support\Polish::price($loan->price) }}</td>
                                        <td data-label="Status"><span class="rv-status {{ $loan->status !== 'zwrócone' ? 'rv-status--live' : '' }}">{{ $loan->status }}</span></td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($loans->hasPages())
                    <nav class="mt-4 d-flex justify-content-center" aria-label="Paginacja listy zamówień">
                        {{ $loans->onEachSide(1)->links('vendor.pagination.rentalvod') }}
                    </nav>
                @endif
            @endif
        </section>
    </main>

    @include('layouts.footer', ['fixedBottom' => false])

    <script src="{{ \App\Support\Assets::url('vendor/chart.js/chart.umd.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('priceHistogram');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            const prices = @json($loans->getCollection()->pluck('price')->toArray());

            const styles = getComputedStyle(document.documentElement);
            const textColor = styles.getPropertyValue('--rv-text').trim() || '#333';
            const gridColor = styles.getPropertyValue('--rv-border-soft').trim() || '#ccc';

            new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: prices.map((price, index) => `Zamówienie ${index + 1}`),
                    datasets: [{
                        label: 'Cena zamówienia (zł)',
                        data: prices,
                        backgroundColor: 'rgba(179, 18, 42, 0.65)',
                        borderColor: 'rgba(179, 18, 42, 1)',
                        borderWidth: 1,
                        maxBarThickness: 48
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches
                        ? false
                        : undefined,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'Cena (zł)', color: textColor },
                            ticks: { color: textColor },
                            grid: { color: gridColor }
                        },
                        x: {
                            title: { display: true, text: 'Zamówienia', color: textColor },
                            ticks: { color: textColor },
                            grid: { color: gridColor }
                        }
                    },
                    plugins: {
                        legend: { position: 'top', labels: { color: textColor } },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ` ${context.raw} zł`;
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>

</html>
