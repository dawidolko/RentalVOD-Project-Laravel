<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Puts the public demo back to its sample data: a fresh SQLite file is built
 * beside the live one, the administrator gets DEMO_ADMIN_PASSWORD (or a random
 * one nobody knows), and the finished file takes the place of the old one in a
 * single step, so visitors never meet a half-filled database. Sessions and the
 * cache go too. It refuses to run outside the demo, because it deletes
 * everything.
 */
class ResetDemo extends Command
{
    protected $signature = 'app:reset-demo';

    protected $description = 'Put the public demo back to its sample data (deletes everything else)';

    public function handle(): int
    {
        $live = config('database.connections.sqlite.database');
        if (! config('demo.enabled') || config('database.default') !== 'sqlite' || $live === ':memory:') {
            $this->error('This is not the demo (DEMO_MODE and an SQLite file are needed); nothing was changed.');

            return self::FAILURE;
        }

        $next = $live.'.next';
        File::delete([$next, $next.'-journal']);
        File::put($next, '');
        config(['database.connections.sqlite.database' => $next]);
        DB::purge('sqlite');

        Artisan::call('migrate', ['--force' => true, '--seed' => true], $this->output);
        $password = config('demo.admin_password') ?: Str::random(48);
        User::where('role_id', 1)->get()->each(fn (User $admin) => $admin->update(['password' => $password]));

        DB::purge('sqlite');
        config(['database.connections.sqlite.database' => $live]);
        File::move($next, $live);

        if (config('session.driver') === 'file') {
            File::delete(File::files(config('session.files')));
        }
        Artisan::call('cache:clear', [], $this->output);
        $this->info('The demo is back to its sample data.');

        return self::SUCCESS;
    }
}
