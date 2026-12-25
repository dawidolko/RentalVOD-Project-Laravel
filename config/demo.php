<?php

/*
 * The public demo (deploy/README.md). With DEMO_MODE on, App\Http\Middleware\DemoMode lets through only the
 * writes listed in "writes", so nothing a visitor types is kept; app:reset-demo puts the sample data back every
 * night and gives the administrator the password from DEMO_ADMIN_PASSWORD. "account" is the sample user the
 * one-click button on the login page signs in as. DEMO_INDEX lets search engines in.
 */
return [
    'enabled' => (bool) env('DEMO_MODE', false),
    'index' => (bool) env('DEMO_INDEX', false),
    'account' => env('DEMO_ACCOUNT', 'anna.nowak@example.com'),
    'admin_password' => env('DEMO_ADMIN_PASSWORD'),
    'writes_per_minute' => 60,
    'writes' => [
        'login.authenticate',
        'demo.login',
        'logout',
        'cart.*',
        'checkout',
        'user.upgradeToPremium',
        'friends.*',
        'movies.recommend',
    ],
];
