<?php

/**
 * Initials, colours and the choice between a picture and initials
 * (App\Support\Avatar, components/avatar).
 */

namespace Tests\Unit;

use App\Models\User;
use App\Support\Avatar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use ReadsContrast, RefreshDatabase;

    #[DataProvider('names')]
    public function test_initials_come_from_the_first_and_the_last_word(string $name, string $initials): void
    {
        $this->assertSame($initials, Avatar::initials($name));
    }

    public static function names(): array
    {
        return [
            ['Jan Kowalski', 'JK'],
            ['łucja Żak-Nowak', 'ŁN'],
            ['Świętosława', 'Ś'],
            ["  Anna   Maria\tOlko ", 'AO'],
            ['', '?'],
            ['<b>', 'B'],
        ];
    }

    public function test_one_name_keeps_one_colour_and_white_letters_can_be_read_on_every_colour(): void
    {
        $this->assertSame(Avatar::ink('Jan Kowalski'), Avatar::ink(' jan kowalski '));
        foreach (Avatar::INKS as $ink) {
            $this->assertGreaterThanOrEqual(4.5, $this->contrast('#ffffff', $ink), $ink);
        }
    }

    public function test_the_shared_default_drawing_is_replaced_by_initials(): void
    {
        $user = (new User(['first_name' => 'Ewa', 'last_name' => 'Lis']))->forceFill(['avatar' => 'storage/img/user.png']);
        $html = $this->blade('<x-avatar :user="$user" />', ['user' => $user]);
        $html->assertDontSee('<img', false)->assertSee('EL')->assertSee('aria-hidden="true"', false);

        $user->avatar = 'storage/avatars/a.webp';
        $this->blade('<x-avatar :user="$user" label="Twój awatar" />', ['user' => $user])
            ->assertSee('storage/avatars/a.webp', false)->assertSee('alt="Twój awatar"', false);
    }

    public function test_a_deleted_account_still_gets_an_avatar(): void
    {
        $this->blade('<x-avatar :user="null" />')->assertSee('?');
    }
}
