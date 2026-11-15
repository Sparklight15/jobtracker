<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Profile\UpdateProfileAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileAction $update): JsonResponse
    {
        $user = $update->handle($request->user(), $request->validated());

        return response()->json([
            'message' => __('profile.saved'),
            'data' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }
}
