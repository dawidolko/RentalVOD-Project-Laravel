<?php

namespace App\Support;

/**
 * Polish plural forms for the Blade views.
 *
 * Polish has three forms: one (1 film), few (2-4, 22-24... filmy) and many
 * (0, 5-21, 25... filmów). The app locale defaults to English, so the
 * framework's trans_choice() would pick the English rule; this helper keeps
 * the Polish copy correct whatever the locale is.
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
}
