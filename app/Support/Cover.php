<?php

namespace App\Support;

/**
 * The cover of a film that has no picture, drawn in code: a flat plate in two inks of the
 * genre, one figure cut from plain shapes, and the title set over it
 * (resources/views/components/cover.blade.php). No studio artwork is used.
 *
 * A genre decides the inks and the figure; the title decides how the figure is
 * placed, so two films of one genre are relatives and not copies. The same
 * plate with the genre's name is the tile of a genre without pictures. The type is cream
 * (TYPE) and passes 4.5:1 on "ground" and on "shade"; the third ink, "light",
 * stays in the upper right corner, away from the type (tests/Unit/CoverTest.php).
 */
final class Cover
{
    public const TYPE = '#fbf3e9';

    /** genre => [ground, shade, light, figure] */
    private const PLATES = [
        'Akcja' => ['#a8122a', '#7a0d20', '#f2c14e', 'slashes'],
        'Komedia' => ['#96450b', '#743307', '#ffd166', 'tumble'],
        'Dramat' => ['#3c3431', '#2a2321', '#e0a58c', 'spotlight'],
        'Fantasy' => ['#1f4a38', '#143528', '#e7c46a', 'arches'],
        'Horror' => ['#1d1416', '#4a0d16', '#e0323a', 'door'],
        'Romans' => ['#8a2a42', '#671d30', '#f4a7a0', 'pair'],
        'Przygodowy' => ['#5d4a12', '#43350b', '#f0a63c', 'ridges'],
        'Thriller' => ['#16393c', '#0d2628', '#e8663a', 'blinds'],
        'Science fiction' => ['#17323a', '#0e2127', '#8fd8c8', 'orbits'],
        'Dokumentalny' => ['#454a38', '#31352a', '#d8d2b0', 'viewfinder'],
        'Animacja' => ['#0e5a54', '#0a423e', '#ff9a6b', 'bounce'],
        'Biograficzny' => ['#583a26', '#3f281a', '#e3b27a', 'print'],
        'Historyczny' => ['#574729', '#3f331c', '#dd7a54', 'columns'],
        'Muzyczny' => ['#74204a', '#551535', '#ffb84d', 'record'],
        'Wojenny' => ['#424830', '#2f3422', '#d9674c', 'chevrons'],
        'Western' => ['#843b16', '#642a0d', '#f0c060', 'mesa'],
        'Sportowy' => ['#1f5c39', '#154429', '#f3ead2', 'track'],
        'Kryminał' => ['#2b2928', '#171515', '#f2c14e', 'tape'],
        'Tajemnica' => ['#2d3237', '#1c2024', '#c9d66b', 'stairs'],
        'Rodzinny' => ['#1f566a', '#164050', '#ffc857', 'balls'],
    ];

    /** The names two genres had in the first sample catalogue, which older databases still hold. */
    private const FORMER = ['Naukowa-fikcja' => 'Science fiction', 'Mystery' => 'Tajemnica'];

    private function __construct(
        public readonly string $ground,
        public readonly string $shade,
        public readonly string $light,
        public readonly string $figure,
        public readonly string $text,
        private readonly int $seed,
    ) {}

    /** A plate for a film; a genre added later borrows the plate its name falls on. */
    public static function for(string $title, ?string $genre): self
    {
        $plates = array_values(self::PLATES);
        $plate = self::PLATES[self::FORMER[$genre] ?? $genre] ?? $plates[crc32((string) $genre) % count($plates)];

        $seed = crc32($title);
        /* Every other title turns the two dark inks round. */
        [$ground, $shade] = $seed % 2 && $title !== $genre ? [$plate[1], $plate[0]] : [$plate[0], $plate[1]];

        return new self($ground, $shade, $plate[2], $plate[3], $title, $seed);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function plates(): array
    {
        return self::PLATES;
    }

    /**
     * The size of the title in hundredths of the plate's width: the largest
     * step at which the longest word fits the line and the title fits three
     * lines (capitals of the display face are about 0.5 em wide).
     */
    public function size(): float
    {
        $words = preg_split('/\s+/u', trim($this->text)) ?: [''];
        $longest = max(array_map('mb_strlen', $words));
        foreach ([22, 19, 16.5, 14, 12, 10.5, 9] as $size) {
            $perLine = floor(88 / (0.5 * $size));
            if ($longest <= $perLine && self::lines($words, (int) $perLine) * $size * 0.9 <= 40) {
                return $size;
            }
        }

        return 8;
    }

    /** @param  string[]  $words */
    private static function lines(array $words, int $perLine): int
    {
        $lines = 1;
        $used = 0;
        foreach ($words as $word) {
            $length = mb_strlen($word);
            if ($used > 0 && $used + 1 + $length > $perLine) {
                $lines++;
                $used = $length;
            } else {
                $used += ($used > 0 ? 1 : 0) + $length;
            }
        }

        return $lines;
    }

    /** A steady number from $min to $max that depends on the title only; $n picks another one. */
    private function pick(int $n, float $min, float $max): float
    {
        return round($min + (crc32($this->seed.':'.$n) % 1000) / 999 * ($max - $min), 1);
    }

    /** The shapes of the figure, for a view box of 160 by 100. */
    public function shapes(): string
    {
        $s = $this->shade;
        $l = $this->light;
        $a = $this->pick(1, 0, 1);
        $x = $this->pick(2, 118, 138);
        $y = $this->pick(3, 15, 22);
        $r = $this->pick(4, 7, 11);

        return match ($this->figure) {
            'slashes' => $this->repeat(4, fn ($i) => $this->poly([[$x - 66 + $i * 30, 100], [$x - 26 + $i * 30, 0], [$x - 14 + $i * 30, 0], [$x - 54 + $i * 30, 100]], $s))
                .$this->poly([[$x + 2, 26], [$x + 12, 0], [$x + 18 + $a * 4, 0], [$x + 8 + $a * 4, 26]], $l),
            'tumble' => $this->repeat(5, fn ($i) => $this->half(12 + $i * 34, 100 - ($i % 2) * 34, 17, ($i * 90 + $this->pick(5, 0, 3) * 90) % 360, $s))
                .$this->half($x, $y + 6, $r + 5, $this->pick(6, -40, 40), $l),
            'spotlight' => $this->poly([[$x - 4, $y], [$x + 4, $y], [$x + 44, 100], [$x - 74 + $a * 20, 100]], $s).$this->circle($x, $y - 4, $r - 1, $l),
            'arches' => $this->repeat(3, fn ($i) => $this->arch($x - 8, 100, 58 - $i * 17, 96 - $i * 21, $i % 2 ? $this->ground : $s)).$this->circle($x + $this->pick(7, -8, 18), 17, $r - 3, $l),
            'door' => $this->poly([[$x - 10, 0], [$x + 12, 0], [$x + 12, 100], [$x - 10, 100]], $s)
                .$this->poly([[$x - 12, 100], [$x + 12, 78], [$x + 12, 100]], $s)
                .$this->poly([[$x + 12, 0], [$x + 12 + $r * 0.55, 4], [$x + 12 + $r * 0.55, 42], [$x + 12, 42]], $l),
            'pair' => $this->circle($x - 20, 46 + $a * 8, 40, $s).$this->circle($x + 18, $y, $r + 3, $l),
            'ridges' => $this->circle($x, $y - 2, $r, $l).$this->poly([[20, 100], [$x - 34, 38 + $a * 8], [$x - 14, 58], [$x + 8, 40], [170, 100]], $s),
            'blinds' => $this->repeat(7, fn ($i) => $this->rect(0, 5 + $i * 14, 160, 7, $s)).$this->rect($x - 16, 5, 24 + $a * 14, 7, $l).$this->rect($x - 4, 19, 12 + $a * 10, 7, $l),
            'orbits' => $this->repeat(3, fn ($i) => $this->ring($x - 14, 52, 24 + $i * 17, 7 - $i, $s)).$this->circle($x + 6 + $a * 6, 22 + $a * 6, $r - 2, $l),
            'viewfinder' => $this->rect($x - 58, 12, 80, 3, $s).$this->rect($x - 58, 12, 3, 24, $s).$this->rect($x + 19, 12, 3, 24, $s).$this->rect($x - 58, 82, 80, 3, $s).$this->rect($x - 58, 61, 3, 24, $s).$this->rect($x + 19, 61, 3, 24, $s).$this->ring($x - 18, 48, 20, 6, $s).$this->circle($x + 8, 25, $r / 2, $l),
            'bounce' => $this->repeat(4, fn ($i) => $this->circle(18 + $i * 27, 84 - $i * (12 + $a * 4), 15 - $i, $s)).$this->circle($x + 8, $y - 2, $r + 1, $l),
            'print' => $this->repeat(5, fn ($i) => $this->ring($x - 20 - $i * 3, 60 + $i * 2, 12 + $i * 13, 5, $s)).$this->circle($x + 12, 18, $r - 3, $l),
            'columns' => $this->poly([[$x - 66, 34], [$x - 20, 12 + $a * 5], [$x + 26, 34]], $s).$this->repeat(5, fn ($i) => $this->rect($x - 62 + $i * 19, 38, 9, 62, $s)).$this->circle($x + 20, 16, $r - 3, $l),
            'record' => $this->circle($x - 14, 50, 46, $s).$this->ring($x - 14, 50, 34, 1.4, $this->ground).$this->ring($x - 14, 50, 26, 1.4, $this->ground).$this->poly([[$x + 26, 4], [$x + 31, 4], [$x + 16 + $a * 4, 40], [$x + 11 + $a * 4, 38]], $l),
            'chevrons' => $this->repeat(3, fn ($i) => $this->poly([[$x - 62, 58 + $i * 24], [$x - 22, 34 + $i * 24], [$x + 18, 58 + $i * 24], [$x + 18, 70 + $i * 24], [$x - 22, 46 + $i * 24], [$x - 62, 70 + $i * 24]], $s)).$this->poly([[$x, $y - 2], [$x + $r + 6, $y - 11], [$x + $r + 6, $y - 4], [$x, $y + 5]], $l),
            'mesa' => $this->circle($x, $y + 2, $r + 4, $l).$this->poly([[0, 78], [34, 78], [42, 50 + $a * 6], [78, 50 + $a * 6], [86, 74], [118, 74], [124, 60], [146, 60], [152, 78], [160, 78], [160, 100], [0, 100]], $s),
            'track' => $this->repeat(4, fn ($i) => $this->lane($x - 40 + $i * 12, 14 + $i * 12, $s)).$this->rect($x + 12, 12 + $a * 10, 16, 3.4, $l).$this->rect($x + 4, 19 + $a * 10, 24, 3.4, $l),
            'tape' => $this->poly([[0, 86], [160, 34 + $a * 14], [160, 52 + $a * 14], [0, 100]], $s).$this->poly([[0, 30 + $a * 10], [160, 88], [160, 100], [0, 48 + $a * 10]], $s).$this->poly([[$x - 14, 0], [$x, 0], [160, 22 + $a * 8], [160, 34 + $a * 8]], $l),
            'stairs' => $this->repeat(6, fn ($i) => $this->rect(34 + $i * 21, 88 - $i * 13, 160, 13, $i % 2 ? $this->ground : $s)).$this->poly([[$x + 4, 8], [$x + 4 + $r + 4, 8], [$x + 4 + $r + 4, 8 + $r + 6], [$x + 4, 8 + $r + 6]], $l),
            'balls' => $this->circle($x - 56, 78, 30, $s).$this->circle($x - 8, 62, 20 + $a * 6, $s).$this->circle($x + 16, $y - 2, $r, $l),
        };
    }

    private function repeat(int $times, callable $draw): string
    {
        return implode('', array_map($draw, range(0, $times - 1)));
    }

    private function poly(array $points, string $fill): string
    {
        return '<path fill="'.$fill.'" d="M'.implode('L', array_map(fn ($p) => round($p[0], 1).' '.round($p[1], 1), $points)).'z"/>';
    }

    private function rect(float $x, float $y, float $w, float $h, string $fill): string
    {
        return $this->poly([[$x, $y], [$x + $w, $y], [$x + $w, $y + $h], [$x, $y + $h]], $fill);
    }

    private function circle(float $x, float $y, float $r, string $fill): string
    {
        return '<circle cx="'.$x.'" cy="'.$y.'" r="'.$r.'" fill="'.$fill.'"/>';
    }

    private function ring(float $x, float $y, float $r, float $width, string $ink): string
    {
        return '<circle cx="'.$x.'" cy="'.$y.'" r="'.$r.'" fill="none" stroke="'.$ink.'" stroke-width="'.$width.'"/>';
    }

    private function half(float $x, float $y, float $r, float $turn, string $fill): string
    {
        return '<path fill="'.$fill.'" transform="rotate('.$turn.' '.$x.' '.$y.')" d="M'.($x - $r).' '.$y.'a'.$r.' '.$r.' 0 0 1 '.(2 * $r).' 0z"/>';
    }

    private function arch(float $x, float $bottom, float $half, float $height, string $fill): string
    {
        return '<path fill="'.$fill.'" d="M'.($x - $half).' '.$bottom.'V'.max($bottom - $height + $half, 0).'a'.$half.' '.$half.' 0 0 1 '.(2 * $half).' 0V'.$bottom.'z"/>';
    }

    private function lane(float $x, float $y, string $ink): string
    {
        return '<path fill="none" stroke="'.$ink.'" stroke-width="6" d="M170 '.$y.'H'.($x + 26).'a26 26 0 0 0 -26 26V110"/>';
    }
}
