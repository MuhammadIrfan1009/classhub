<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/kelas', function () {
        return view('classes.index');
    })->name('classes.index');

    Route::get('/pengaturan-saya', function () {
        return view('settings.profile');
    })->name('profile.edit');
});
