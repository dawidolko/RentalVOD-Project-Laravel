<?php

namespace App\Support;

use App\Models\User;

/**
 * The initials avatar of a person who has not uploaded a picture
 * (resources/views/components/avatar.blade.php).
 *
 * The colour comes from the name, so one person has one colour on every page.
 * Every ink carries white letters at 4.5:1 or more in both themes
 * (tests/Unit/AvatarTest.php).
 */
final class Avatar
{
    public const INKS = [
        '#a1102a', '#8f3d12', '#7a5200', '#566012', '#2b6636',
        '#0e6358', '#155f78', '#2f5488', '#8a2f55', '#5a4a42',
    ];

    /** First letters of the first and the last word; a question mark when there is no name. */
    public static function initials(string $name): string
    {
        $words = preg_split('/[^\pL\pN]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return '?';
        }
        $letters = mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : '');

        return mb_strtoupper($letters);
    }

    public static function ink(string $name): string
    {
        return self::INKS[crc32(mb_strtolower(trim($name))) % count(self::INKS)];
    }

    /** Address of the picture the person uploaded, or null. */
    public static function picture(?User $user): ?string
    {
        return $user?->hasOwnAvatar() ? asset($user->avatar) : null;
    }
}
