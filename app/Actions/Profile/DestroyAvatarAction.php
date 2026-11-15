<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DestroyAvatarAction
{
    public function handle(User $user): User
    {
        $oldPath = $user->avatar_path;

        if ($oldPath) {
            $user->forceFill(['avatar_path' => null])->save();
            Storage::disk('public')->delete($oldPath);
        }

        return $user;
    }
}
