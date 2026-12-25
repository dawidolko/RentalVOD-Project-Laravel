<?php

/**
 * The contrast ratio of two hex colours, as WCAG 2.2 defines it.
 */

namespace Tests\Unit;

trait ReadsContrast
{
    private function contrast(string $a, string $b): float
    {
        $light = array_map(function (string $hex): float {
            [$r, $g, $b] = array_map(function (string $part): float {
                $value = hexdec($part) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        }, [$a, $b]);

        return (max($light) + 0.05) / (min($light) + 0.05);
    }
}
