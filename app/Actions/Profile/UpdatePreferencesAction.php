<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;

class UpdatePreferencesAction
{
    /**
     * @param  array{locale?: string, theme?: string}  $data
     */
    public function handle(User $user, array $data): User
    {
        if ($data !== []) {
            $user->update($data);
        }

        return $user;
    }
}
