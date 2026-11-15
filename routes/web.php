<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\Profile\AvatarController;
use App\Http\Controllers\Profile\PreferencesController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Profile\SendResetLinkController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Area tamu: hanya bisa dibuka kalau belum login.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    // Batas percobaan login dijaga RateLimiter di LoginUserAction (per email + IP).
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
});

// Tujuan link di email reset. Terbuka untuk tamu dan user yang sedang login
// (link bisa dikirim dari halaman Profil). Untuk cek tampilan tanpa email, buka:
//   /reset-password/abc123?email=nama@email.com
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('password.update');

// Halaman uji template pop up alert (hapus kalau sudah tidak dibutuhkan)
Route::view('/alert-demo', 'alert-demo')->name('alert.demo');

// Halaman Kanban sudah dipindah jadi tab di Data Master.
// Redirect ini menjaga link/bookmark lama tetap jalan.
Route::redirect('/kanban', '/master#kanban');

// Area pengguna: wajib login.
Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/master', [MasterController::class, 'index'])->name('master.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [AvatarController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('profile.avatar.store');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::patch('/profile/preferences', [PreferencesController::class, 'update'])
        ->middleware('throttle:60,1')
        ->name('profile.preferences.update');
    Route::post('/profile/send-reset', SendResetLinkController::class)
        ->middleware('throttle:5,1')
        ->name('profile.send-reset');
});
