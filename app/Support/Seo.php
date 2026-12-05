<?php

namespace App\Support;

/**
 * Titles, descriptions and structured data for the public pages.
 *
 * Search results show about 50-60 characters of a title and 140-160 of a
 * description, so both are built to land in that range instead of being cut
 * by the search engine: the page's own name first, the brand last, and a call
 * to action closing the description when one fits.
 */
final class Seo
{
    public const BRAND = 'RentalVOD';

    private const TITLE_MIN = 50;

    private const TITLE_MAX = 60;

    private const DESCRIPTION_MIN = 140;

    private const DESCRIPTION_MAX = 160;

    /** Generic closing calls to action, short to long. */
    private const CALLS_TO_ACTION = [
        'Sprawdź.',
        'Zobacz ofertę.',
        'Wypożycz online.',
        'Wybierz film na wieczór.',
        'Wypożycz film online w RentalVOD.',
    ];

    /**
     * A 50-60 character title: the label, then the first hint that lands the
     * whole in range, then the brand. Without a fit, the longest candidate up
     * to 60 characters wins; a label too long for anything else stands alone.
     *
     * @param  string[]  $hints
     */
    public static function title(string $label, array $hints = []): string
    {
        $brand = ' | '.self::BRAND;
        $candidates = [$label.$brand];
        foreach ($hints as $hint) {
            $candidates[] = $label.' - '.$hint.$brand;
        }

        foreach ($candidates as $candidate) {
            $length = mb_strlen($candidate);
            if ($length >= self::TITLE_MIN && $length <= self::TITLE_MAX) {
                return $candidate;
            }
        }

        $fitting = array_filter($candidates, fn ($c) => mb_strlen($c) <= self::TITLE_MAX);
        usort($fitting, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return $fitting[0] ?? $label;
    }

    /**
     * A 140-160 character description that ends with a call to action.
     *
     * The text is cut at sentence ends only. Every combination with a call to
     * action is tried before the bare texts, so one closes the description
     * whenever it fits; failing that, the longest text under 160 characters
     * is used, and only a single over-long sentence is shortened at a word.
     *
     * @param  string[]  $cta  page-specific calls to action, tried first
     */
    public static function description(string $text, string $extra = '', array $cta = []): string
    {
        $sentences = array_merge(self::sentences($text), self::sentences($extra));
        $actions = array_merge($cta, self::CALLS_TO_ACTION);

        $bases = [];
        for ($count = count($sentences); $count >= 1; $count--) {
            $bases[] = implode(' ', array_slice($sentences, 0, $count));
        }

        $candidates = [];
        foreach ($bases as $base) {
            foreach ($actions as $action) {
                $candidates[] = $base.' '.$action;
            }
        }
        $candidates = array_merge($candidates, $bases);

        foreach ($candidates as $candidate) {
            $length = mb_strlen($candidate);
            if ($length >= self::DESCRIPTION_MIN && $length <= self::DESCRIPTION_MAX) {
                return $candidate;
            }
        }

        $fitting = array_filter($candidates, fn ($c) => mb_strlen($c) <= self::DESCRIPTION_MAX);
        usort($fitting, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        if ($fitting) {
            return $fitting[0];
        }

        $first = $sentences[0] ?? '';
        $cut = mb_substr($first, 0, self::DESCRIPTION_MAX - 3);

        return preg_replace('/\s+\S*$/u', '', $cut).'...';
    }

    /**
     * JSON for an inline <script type="application/ld+json">.
     *
     * Film titles, descriptions and opinions come from the database, and a
     * plain json_encode leaves "</script>" intact, which would close the tag
     * and run whatever follows. The HEX flags turn < > & ' " into \u escapes
     * that JSON parsers read back as the same characters; U+2028 and U+2029
     * are escaped by json_encode already when unicode is left unescaped.
     */
    public static function jsonLd(array $data): string
    {
        return json_encode(
            $data,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    /** @return string[] */
    private static function sentences(string $text): array
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
        if ($clean === '') {
            return [];
        }
        if (! preg_match('/[.!?]$/u', $clean)) {
            $clean .= '.';
        }

        return preg_split('/(?<=[.!?])\s+/u', $clean);
    }
}
