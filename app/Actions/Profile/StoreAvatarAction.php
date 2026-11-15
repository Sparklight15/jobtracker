<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class StoreAvatarAction
{
    public function handle(User $user, UploadedFile $file): User
    {
        $oldPath = $user->avatar_path;

        $path = $file->store('avatars', 'public');

        if ($path === false) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        $user->forceFill(['avatar_path' => $path])->save();

        // Foto lama baru dihapus setelah yang baru aman tersimpan.
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $user;
    }
}
