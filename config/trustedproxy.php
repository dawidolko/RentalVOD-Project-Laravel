<?php

/*
 * Whose X-Forwarded-* headers are believed: addresses or networks separated by commas. Empty means nobody.
 */
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
