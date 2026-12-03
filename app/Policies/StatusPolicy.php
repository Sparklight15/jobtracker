<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Status;
use App\Models\User;

class StatusPolicy
{
    /** Hanya pemilik data yang boleh mengubah. */
    public function update(User $user, Status $model): bool
    {
        return $user->id === $model->user_id;
    }

    /** Hanya pemilik data yang boleh menghapus. */
    public function delete(User $user, Status $model): bool
    {
        return $user->id === $model->user_id;
    }
}
