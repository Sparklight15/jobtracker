<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginUserAction $action): RedirectResponse
    {
        $action->execute(
            $request->validated('email'),
            $request->validated('password'),
            (string) $request->ip(),
        );

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
