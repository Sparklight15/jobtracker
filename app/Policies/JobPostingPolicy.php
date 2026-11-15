<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\JobPosting;
use App\Models\User;

class JobPostingPolicy
{
    /** Hanya pemilik data yang boleh mengubah. */
    public function update(User $user, JobPosting $model): bool
    {
        return $user->id === $model->user_id;
    }

    /** Hanya pemilik data yang boleh menghapus. */
    public function delete(User $user, JobPosting $model): bool
    {
        return $user->id === $model->user_id;
    }
}
