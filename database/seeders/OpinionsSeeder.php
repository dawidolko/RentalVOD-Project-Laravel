<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Opinion;
use Illuminate\Database\Seeder;

/**
 * Opinions of the sample customers. The people do not exist and the opinions are written for this project; each says
 * something about its own film. Each row: customer, days ago, text.
 */
class OpinionsSeeder extends Seeder
{
    /** @var array<string, list<array{int, int, string}>> */
    private const OPINIONS = [
        'safety-last' => [
            [6, 4, 'Ręce mi się pociły, a wiem przecież, jak to się skończy. Ostatnie dwadzieścia minut na ścianie wieżowca jest bezbłędne.'],
            [3, 10, 'Pierwsza połowa w sklepie trochę się dłuży, ale klientki walczące o materiał na wyprzedaży wynagradzają wszystko.'],
            [11, 20, 'Obejrzałam z dziećmi. Bały się bardziej niż na niejednym nowym filmie.'],
        ],
        'the-general' => [
            [2, 6, 'Pościg w jedną stronę, a potem ten sam pościg z powrotem. Każdy żart wraca w drugiej połowie odwrócony.'],
            [7, 6, 'Najlepszy film o pociągach, jaki widziałem. Lokomotywa spadająca z mostu jest prawdziwa.'],
            [12, 23, 'Mało napisów, wszystko widać z samego ruchu. Polecam komuś, kto nigdy nie oglądał kina niemego.'],
        ],
        'charade' => [
            [6, 18, 'Do końca nie wiedziałam, komu wierzyć. I te płaszcze Audrey Hepburn.'],
            [10, 3, 'Dowcipny kryminał z Paryżem w tle. Scena z pomarańczą świetna.'],
        ],
        'nosferatu' => [
            [5, 18, 'Cień na schodach straszy bardziej niż niejeden potwór z komputera.'],
            [4, 11, 'Aktorstwo bywa przesadne, ale sam Orlok naprawdę niepokoi.'],
        ],
        'a-trip-to-the-moon' => [
            [7, 10, 'Czternaście minut i więcej pomysłów niż w niektórych całych serialach. Zwróćcie uwagę na parasole.'],
        ],
        'night-of-the-living-dead' => [
            [9, 8, 'Najstraszniejsi są ci w środku, a nie ci na zewnątrz. Zakończenie siedzi w głowie.'],
            [13, 26, 'Widać skromny budżet, ale napięcie rośnie co minutę.'],
        ],
        'sherlock-jr' => [
            [8, 15, 'Moment, w którym wchodzi w ekran, obejrzałem trzy razy i dalej nie wiem, jak to zmontowali.'],
            [12, 4, 'Krótki, więc idealny na wieczór, gdy nie ma się siły na nic długiego.'],
        ],
        'the-phantom-of-the-opera' => [
            [14, 7, 'Zdjęcie maski nadal działa. Historia prosta, za to dekoracje ogromne.'],
        ],
        'the-stranger' => [
            [7, 25, 'Zegar na wieży jest tu równie ważny jak aktorzy. Dobry thriller na deszczowy dzień.'],
            [18, 12, 'Szybko wiadomo, kto jest zły, ale i tak ciekawie się patrzy, kiedy zauważą to inni.'],
        ],
        'detour' => [
            [3, 17, 'Niecałe siedemdziesiąt minut i ani jednej dobrej decyzji bohatera. Ann Savage kradnie film.'],
        ],
        'sunrise' => [
            [4, 24, 'Myślałam, że będzie ponuro, a środek w mieście jest radosny i ciepły.'],
        ],
        'steamboat-bill-jr' => [
            [11, 28, 'Ściana domu przewraca się naprawdę, a on stoi dokładnie tam, gdzie jest okno.'],
        ],
        'the-mark-of-zorro' => [
            [9, 21, 'Fairbanks skacze przez stoły, jakby nic nie ważył. Lekka, wesoła przygoda.'],
        ],
        'wings' => [
            [3, 32, 'Walki w powietrzu robią wrażenie do dziś. Wątek miłosny trochę słabszy.'],
        ],
        'a-star-is-born' => [
            [6, 31, 'Smutniejszy, niż się spodziewałam. Kolory z 1937 roku są przepiękne.'],
        ],
        'his-girl-friday' => [
            [2, 26, 'Mówią tak szybko, że musiałam cofać. Na drugi raz śmiałam się jeszcze więcej.'],
        ],
        'sintel' => [
            [8, 17, 'Piętnaście minut, a zakończenie boli jak po długim filmie. Obejrzyjcie napisy końcowe.'],
            [11, 8, 'Piękne góry i świetna muzyka. Historia prosta, ale zostaje w pamięci.'],
        ],
        'big-buck-bunny' => [
            [13, 14, 'Bez słów, więc rozumieją go nawet najmłodsi. U nas leci trzeci raz.'],
        ],
        'sprite-fright' => [
            [10, 9, 'Zaczyna się jak bajka, kończy się jak horror. Śmiech gwarantowany.'],
        ],
        'spring' => [
            [6, 11, 'Każdy kadr mógłby wisieć na ścianie. Pies skradł całe osiem minut.'],
        ],
        'tears-of-steel' => [
            [9, 13, 'Roboty na amsterdamskich mostach wyglądają naprawdę dobrze.'],
        ],
        'the-great-train-robbery' => [
            [20, 5, 'Dwanaście minut historii kina. Strzał prosto w kamerę zaskoczył mnie nawet dzisiaj.'],
        ],
    ];

    public function run(): void
    {
        $films = Movie::whereNotNull('media')->pluck('id', 'media');

        foreach (self::OPINIONS as $slug => $opinions) {
            foreach ($opinions as [$user, $ago, $content]) {
                $at = now()->subDays($ago);
                Opinion::forceCreate([
                    'user_id' => $user, 'movie_id' => $films[$slug], 'content' => $content, 'created_at' => $at, 'updated_at' => $at,
                ]);
            }
        }
    }
}
