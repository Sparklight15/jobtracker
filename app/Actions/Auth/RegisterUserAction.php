<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mendaftarkan user baru beserta data bawaannya (status dan opsi).
 * Semua perubahan dalam satu transaksi: berhasil semua atau batal semua.
 */
final class RegisterUserAction
{
    private const NAME_MAX_LENGTH = 100;

    public function execute(string $email, string $password): User
    {
        return DB::transaction(function () use ($email, $password): User {
            $user = User::create([
                'name' => $this->nameFromEmail($email),
                'email' => $email,
                'password' => $password,
            ]);

            $this->seedStatuses($user);
            $this->seedOptions($user);

            return $user;
        });
    }

    // Kolom `users.name` wajib terisi, sedangkan form daftar hanya meminta email.
    private function nameFromEmail(string $email): string
    {
        return Str::limit(Str::before($email, '@'), self::NAME_MAX_LENGTH, '');
    }

    private function seedStatuses(User $user): void
    {
        $user->statuses()->createMany(
            $this->withSortOrder(config('saka.statuses')),
        );
    }

    private function seedOptions(User $user): void
    {
        foreach (config('saka.options') as $type => $items) {
            $user->options()->createMany(
                $this->withSortOrder($items, ['type' => $type]),
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $extra
     * @return list<array<string, mixed>>
     */
    private function withSortOrder(array $items, array $extra = []): array
    {
        return collect($items)
            ->values()
            ->map(fn (array $item, int $index): array => $item + $extra + ['sort_order' => $index + 1])
            ->all();
    }
}
