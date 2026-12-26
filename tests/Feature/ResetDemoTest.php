<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use App\Support\FilmMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * app:reset-demo, the nightly return to the sample data. It works on a file of
 * its own, because the command replaces the whole database.
 */
class ResetDemoTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'demo');
        config([
            'demo.enabled' => true,
            'demo.admin_password' => 'Tylko-do-testu-1&',
            'database.connections.sqlite.database' => $this->file,
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_the_reset_brings_the_sample_data_back(): void
    {
        $this->artisan('app:reset-demo')->assertSuccessful();
        $this->assertTrue(Hash::check('Tylko-do-testu-1&', User::where('role_id', 1)->sole()->password));

        User::where('email', config('demo.account'))->update(['address' => 'changed']);
        Movie::query()->delete();
        $this->artisan('app:reset-demo')->assertSuccessful();

        $this->assertNotSame('changed', User::where('email', config('demo.account'))->value('address'));
        $this->assertSame(count(FilmMedia::films()), Movie::count());
        $this->assertFileDoesNotExist($this->file.'.next');
    }

    public function test_the_reset_refuses_outside_the_demo(): void
    {
        config(['demo.enabled' => false]);

        $this->artisan('app:reset-demo')->assertFailed();
        $this->assertSame(0, filesize($this->file));
    }
}
