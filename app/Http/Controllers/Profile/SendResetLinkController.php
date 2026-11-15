<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Auth\SendPasswordResetLinkAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class SendResetLinkController extends Controller
{
    public function __invoke(Request $request, SendPasswordResetLinkAction $send): JsonResponse
    {
        $status = $send->execute($request->user()->email);

        return match ($status) {
            Password::RESET_LINK_SENT => response()->json(['message' => __('profile.reset_link_sent')]),
            Password::RESET_THROTTLED => response()->json(['message' => __('profile.reset_link_throttled')], 429),
            default => response()->json(['message' => __('profile.reset_link_failed')], 422),
        };
    }
}
