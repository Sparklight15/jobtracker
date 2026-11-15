<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\OptionType;
use App\Enums\StageKey;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

// Memakai DatabaseTransactions (bukan RefreshDatabase): tabel SAKA dibuat lewat SQL, tidak ada migrasinya.
class RegisterTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, string>
     */
    private function validInput(array $override = []): array
    {
        return array_merge([
            'email' => 'budi.santoso@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    #[Test]
    public function tamu_bisa_membuka_halaman_daftar(): void
    {
        $this->get(route('register'))->assertOk();
    }

    #[Test]
    public function user_yang_sudah_login_dialihkan_ke_dashboard(): void
    {
        $user = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123']);

        $this->actingAs($user)->get(route('register'))->assertRedirect(route('dashboard'));
    }

    #[Test]
    public function daftar_berhasil_membuat_user_dan_langsung_login(): void
    {
        $response = $this->post(route('register.store'), $this->validInput());

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi.santoso@example.com')->firstOrFail();
        $this->assertSame('budi.santoso', $user->name);
        $this->assertNotSame('rahasia123', $user->password);
    }

    #[Test]
    public function daftar_membuat_delapan_status_bawaan_berurutan(): void
    {
        $this->post(route('register.store'), $this->validInput());

        $user = User::where('email', 'budi.santoso@example.com')->firstOrFail();
        $statuses = $user->statuses()->orderBy('sort_order')->get();

        $this->assertCount(8, $statuses);
        $this->assertSame(StageKey::cases(), $statuses->map(fn (Status $status) => $status->stage_key)->all());
        $this->assertSame(range(1, 8), $statuses->pluck('sort_order')->all());
    }

    #[Test]
    public function daftar_membuat_semua_opsi_bawaan(): void
    {
        $this->post(route('register.store'), $this->validInput());

        $user = User::where('email', 'budi.santoso@example.com')->firstOrFail();
        $expected = collect(config('saka.options'))->flatten(1)->count();

        $this->assertSame($expected, $user->options()->count());

        foreach (OptionType::cases() as $type) {
            $this->assertTrue($user->options()->where('type', $type->value)->exists(), "Opsi {$type->value} kosong");
        }
    }

    #[Test]
    public function opsi_prioritas_memiliki_bobot_satu_sampai_tiga(): void
    {
        $this->post(route('register.store'), $this->validInput());

        $user = User::where('email', 'budi.santoso@example.com')->firstOrFail();
        $weights = $user->options()
            ->where('type', OptionType::Priority->value)
            ->orderBy('sort_order')
            ->pluck('weight')
            ->all();

        $this->assertSame([1, 2, 3], $weights);
    }

    #[Test]
    public function data_bawaan_hanya_milik_user_yang_mendaftar(): void
    {
        $this->post(route('register.store'), $this->validInput());
        auth()->logout();
        $this->post(route('register.store'), $this->validInput(['email' => 'sari@example.com']));

        $budi = User::where('email', 'budi.santoso@example.com')->firstOrFail();
        $sari = User::where('email', 'sari@example.com')->firstOrFail();

        $this->assertSame(8, $budi->statuses()->count());
        $this->assertSame(8, $sari->statuses()->count());
        $this->assertSame($budi->options()->count(), $sari->options()->count());
    }

    #[Test]
    public function email_disimpan_dalam_huruf_kecil(): void
    {
        $this->post(route('register.store'), $this->validInput(['email' => '  Budi@Example.COM ']));

        $this->assertDatabaseHas('users', ['email' => 'budi@example.com']);
    }

    #[Test]
    public function email_yang_sudah_terdaftar_ditolak(): void
    {
        User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123']);

        $response = $this->post(route('register.store'), $this->validInput(['email' => 'BUDI@example.com']));

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(1, User::where('email', 'budi@example.com')->count());
    }

    #[Test]
    public function password_kurang_dari_delapan_karakter_ditolak(): void
    {
        $response = $this->post(route('register.store'), $this->validInput([
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'budi.santoso@example.com']);
    }

    #[Test]
    public function konfirmasi_password_yang_tidak_cocok_ditolak(): void
    {
        $response = $this->post(route('register.store'), $this->validInput(['password_confirmation' => 'beda12345']));

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    #[Test]
    public function format_email_yang_salah_ditolak(): void
    {
        $this->post(route('register.store'), $this->validInput(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');
    }

    #[Test]
    public function pendaftaran_dibatasi_sepuluh_percobaan_per_menit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('register.store'), $this->validInput(['email' => 'salah']));
        }

        $this->post(route('register.store'), $this->validInput(['email' => 'salah']))->assertStatus(429);
    }
}
