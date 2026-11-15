<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;

class UpdateProfileAction
{
    /**
     * @param  array{name: string}  $data
     */
    public function handle(User $user, array $data): User
    {
        $user->update([
            'name' => $data['name'],
        ]);

        return $user;
    }
}
