<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Profile\DestroyAvatarAction;
use App\Actions\Profile\StoreAvatarAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StoreAvatarRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvatarController extends Controller
{
    public function store(StoreAvatarRequest $request, StoreAvatarAction $store): JsonResponse
    {
        $user = $store->handle($request->user(), $request->file('avatar'));

        return response()->json([
            'message' => __('profile.avatar_saved'),
            'data' => ['avatar_url' => $user->avatar_url],
        ]);
    }

    public function destroy(Request $request, DestroyAvatarAction $destroy): JsonResponse
    {
        $user = $destroy->handle($request->user());

        return response()->json([
            'message' => __('profile.avatar_removed'),
            'data' => ['avatar_url' => $user->avatar_url],
        ]);
    }
}
