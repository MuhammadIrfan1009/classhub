<?php

use App\Http\Controllers\ClassMemberController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\JoinClassroomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/kelas', [ClassroomController::class, 'index'])->name('classes.index');
    Route::get('/kelas/buat', [ClassroomController::class, 'create'])->name('classes.create');
    Route::post('/kelas', [ClassroomController::class, 'store'])->name('classes.store');

    Route::get('/gabung', [JoinClassroomController::class, 'create'])->name('classes.join.create');
    Route::post('/gabung', [JoinClassroomController::class, 'store'])
        ->middleware('throttle:join-class')
        ->name('classes.join.store');

    Route::prefix('/kelas/{class}')
        ->whereNumber('class')
        ->middleware('class.member')
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [DashboardController::class, 'show'])->name('classes.show');
            Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('classes.dashboard');
            Route::get('/pengaturan-kelas', [ClassroomController::class, 'edit'])->name('classes.settings.edit');
            Route::put('/pengaturan-kelas', [ClassroomController::class, 'update'])->name('classes.settings.update');
            Route::patch('/status', [ClassroomController::class, 'toggleStatus'])->name('classes.status.toggle');
            Route::get('/foto', [ClassroomController::class, 'photo'])->name('classes.photo');

            Route::post('/keluar', [ClassMemberController::class, 'leave'])->name('classes.leave');

            Route::get('/undangan', [InvitationController::class, 'index'])->name('classes.invitations.index');
            Route::post('/undangan', [InvitationController::class, 'store'])->name('classes.invitations.store');
            Route::post('/undangan/regenerate', [InvitationController::class, 'regenerate'])->name('classes.invitations.regenerate');
            Route::patch('/undangan/{invitation}/nonaktifkan', [InvitationController::class, 'deactivate'])->name('classes.invitations.deactivate');

            Route::get('/anggota', [ClassMemberController::class, 'index'])->name('classes.members.index');
            Route::patch('/anggota/{member}/setujui', [ClassMemberController::class, 'approve'])->name('classes.members.approve');
            Route::patch('/anggota/{member}/tolak', [ClassMemberController::class, 'reject'])->name('classes.members.reject');
            Route::delete('/anggota/{member}', [ClassMemberController::class, 'destroy'])->name('classes.members.destroy');
        });

    Route::get('/pengaturan-saya', function () {
        return view('settings.profile');
    })->name('profile.edit');
});
