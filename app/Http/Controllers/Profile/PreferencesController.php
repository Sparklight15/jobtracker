<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Profile\UpdatePreferencesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePreferencesRequest;
use Illuminate\Http\JsonResponse;

class PreferencesController extends Controller
{
    public function update(UpdatePreferencesRequest $request, UpdatePreferencesAction $update): JsonResponse
    {
        $user = $update->handle($request->user(), $request->validated());

        return response()->json([
            'message' => __('profile.preferences_saved'),
            'data' => [
                'locale' => $user->locale,
                'theme' => $user->theme,
            ],
        ]);
    }
}
