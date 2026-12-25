<?php

namespace App\Support;

/**
 * Addresses of the stylesheets and scripts in public/, with a short hash of the content.
 *
 * The server lets browsers keep these files for a week. Without the hash, a page of a new release was shown with the
 * stylesheet of the old one until the week was over.
 */
final class Assets
{
    /** @var array<string, string> */
    private static array $urls = [];

    public static function url(string $path): string
    {
        return self::$urls[$path] ??= asset($path).self::version(public_path($path));
    }

    private static function version(string $file): string
    {
        return is_file($file) ? '?v='.substr((string) md5_file($file), 0, 10) : '';
    }
}
