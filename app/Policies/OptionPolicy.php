<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Option;
use App\Models\User;

class OptionPolicy
{
    /** Hanya pemilik data yang boleh mengubah. */
    public function update(User $user, Option $model): bool
    {
        return $user->id === $model->user_id;
    }

    /** Hanya pemilik data yang boleh menghapus. */
    public function delete(User $user, Option $model): bool
    {
        return $user->id === $model->user_id;
    }
}
