<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\RegisterUserAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use TypeError;

class RegisterUserActionTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'budi@example.com';

    private const PASSWORD = 'rahasia123';

    public function test_name_is_taken_from_the_part_before_the_at_sign(): void
    {
        $user = app(RegisterUserAction::class)->execute(self::EMAIL, self::PASSWORD);

        $this->assertSame('budi', $user->name);
    }

    public function test_password_is_stored_as_a_hash(): void
    {
        $user = app(RegisterUserAction::class)->execute(self::EMAIL, self::PASSWORD);

        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_failure_midway_leaves_no_half_finished_account(): void
    {
        // Config rusak membuat langkah status gagal setelah user sudah terbentuk,
        // jadi transaksi harus membatalkan user tersebut.
        config(['saka.statuses' => null]);

        $this->assertThrows(
            fn () => app(RegisterUserAction::class)->execute(self::EMAIL, self::PASSWORD),
            TypeError::class,
        );

        $this->assertDatabaseMissing('users', ['email' => self::EMAIL]);
    }
}
