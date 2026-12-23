<?php

use App\Http\Controllers\ClassroomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/kelas', [ClassroomController::class, 'index'])->name('classes.index');
    Route::get('/kelas/buat', [ClassroomController::class, 'create'])->name('classes.create');
    Route::post('/kelas', [ClassroomController::class, 'store'])->name('classes.store');

    Route::prefix('/kelas/{class}')
        ->whereNumber('class')
        ->middleware('class.member')
        ->group(function () {
            Route::get('/', [ClassroomController::class, 'show'])->name('classes.show');
            Route::get('/pengaturan-kelas', [ClassroomController::class, 'edit'])->name('classes.settings.edit');
            Route::put('/pengaturan-kelas', [ClassroomController::class, 'update'])->name('classes.settings.update');
            Route::patch('/status', [ClassroomController::class, 'toggleStatus'])->name('classes.status.toggle');
            Route::get('/foto', [ClassroomController::class, 'photo'])->name('classes.photo');
        });

    Route::get('/pengaturan-saya', function () {
        return view('settings.profile');
    })->name('profile.edit');
});
