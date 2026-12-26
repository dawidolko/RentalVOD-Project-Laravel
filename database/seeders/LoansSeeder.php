<?php

namespace Database\Seeders;

use App\Enums\StatusLoan;
use App\Models\Loan;
use App\Models\Movie;
use Illuminate\Database\Seeder;

/**
 * Rentals of the sample customers, counted back from today, so the ranking, the chart of expenses and the lists look
 * lived in whenever the data is loaded. Each row: customer, film, the day it began (days ago), how many days it lasts.
 * Anna, the customer of the public demo, has two films she can watch now.
 */
class LoansSeeder extends Seeder
{
    /** @var list<array{int, string, int, int}> */
    private const RENTALS = [
        [2, 'safety-last', 1, 7], [2, 'a-trip-to-the-moon', 3, 10], [2, 'the-general', 9, 3], [2, 'charade', 16, 2],
        [2, 'nosferatu', 23, 2], [2, 'his-girl-friday', 27, 1],
        [3, 'the-general', 2, 5], [3, 'safety-last', 12, 2], [3, 'detour', 20, 3], [3, 'wings', 34, 2],
        [4, 'charade', 1, 4], [4, 'nosferatu', 14, 3], [4, 'sunrise', 26, 2],
        [5, 'night-of-the-living-dead', 4, 6], [5, 'nosferatu', 19, 1], [5, 'the-general', 40, 3],
        [6, 'safety-last', 6, 2], [6, 'charade', 21, 3], [6, 'a-star-is-born', 33, 2],
        [7, 'the-general', 8, 2], [7, 'a-trip-to-the-moon', 11, 1], [7, 'the-stranger', 29, 4],
        [8, 'safety-last', 3, 4], [8, 'sherlock-jr', 17, 2], [8, 'the-phantom-of-the-opera', 38, 2],
        [9, 'night-of-the-living-dead', 10, 2], [9, 'the-mark-of-zorro', 24, 3],
        [10, 'charade', 5, 2], [10, 'the-phantom-of-the-opera', 18, 2],
        [11, 'safety-last', 22, 2], [11, 'steamboat-bill-jr', 31, 3],
        [12, 'sherlock-jr', 7, 3], [12, 'the-general', 25, 1],
        [13, 'night-of-the-living-dead', 28, 2], [14, 'the-phantom-of-the-opera', 9, 2],
        [15, 'a-trip-to-the-moon', 13, 1], [16, 'sherlock-jr', 30, 2], [17, 'nosferatu', 36, 2],
        [18, 'the-stranger', 15, 3], [19, 'safety-last', 32, 1], [20, 'the-great-train-robbery', 6, 2],
        [12, 'charade', 12, 2], [15, 'charade', 26, 1], [17, 'charade', 4, 3], [19, 'charade', 37, 2],
        [4, 'steamboat-bill-jr', 41, 2], [20, 'steamboat-bill-jr', 20, 2], [19, 'the-stranger', 8, 2],
        [3, 'sintel', 6, 3], [8, 'sintel', 19, 2], [11, 'sintel', 10, 2], [14, 'sintel', 2, 4], [18, 'sintel', 35, 1],
        [5, 'big-buck-bunny', 9, 1], [13, 'big-buck-bunny', 16, 2], [16, 'big-buck-bunny', 3, 3], [10, 'sprite-fright', 11, 2], [17, 'sprite-fright', 1, 3],
        [6, 'spring', 13, 2], [9, 'tears-of-steel', 15, 2], [7, 'charge', 5, 2],
    ];

    public function run(): void
    {
        $films = Movie::whereNotNull('media')->get()->keyBy('media');
        $today = now()->startOfDay();

        /* The oldest first, so the newest order has the highest number. */
        $rentals = self::RENTALS;
        usort($rentals, fn ($a, $b) => $b[2] <=> $a[2]);

        foreach ($rentals as [$user, $slug, $ago, $days]) {
            $film = $films[$slug];
            $start = $today->copy()->subDays($ago);
            $end = $start->copy()->addDays($days - 1);
            $loan = Loan::create([
                'user_id' => $user,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'price' => $film->currentPrice()->price * $days,
                'status' => $end->lt($today) ? StatusLoan::ZWROCONE : StatusLoan::WYNAJEM,
            ]);
            $loan->movies()->attach($film->id);
        }
    }
}
