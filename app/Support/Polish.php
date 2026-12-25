<?php

namespace App\Support;

/**
 * Polish plural forms and prices for the Blade views.
 *
 * Polish has three forms: one (1 film), few (2-4, 22-24... filmy) and many
 * (0, 5-21, 25... filmów). The copy is written in Polish in the views, and
 * this helper keeps it correct whatever locale the deployment sets.
 */
final class Polish
{
    public static function plural(int $count, string $one, string $few, string $many): string
    {
        $mod10 = $count % 10;
        $mod100 = $count % 100;

        if ($count === 1) {
            return $one;
        }

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return $few;
        }

        return $many;
    }

    /** An amount the way it is written in Polish: 1 234,50 zł. */
    public static function price(float|string|null $amount): string
    {
        return number_format((float) $amount, 2, ',', ' ').' zł';
    }
}
