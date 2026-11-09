<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

// Halaman password baru (tujuan link di email reset).
// {token?} dibuat opsional supaya halamannya bisa dibuka langsung untuk cek tampilan:
//   /reset-password  atau  /reset-password/abc123?email=nama@email.com
Route::get('/reset-password/{token?}', function () {
    return view('auth.reset-password');
})->name('password.reset');

// Halaman uji template pop up alert (hapus kalau sudah tidak dibutuhkan)
Route::view('/alert-demo', 'alert-demo')->name('alert.demo');

Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

// Halaman Kanban sudah dipindah jadi tab di Data Master.
// Redirect ini menjaga link/bookmark lama tetap jalan.
Route::redirect('/kanban', '/master#kanban');

Route::get('/master', function () {
    return view('master');
})->name('master');

Route::get('/profile', function () {
    return view('profile');
})->name('profile');
