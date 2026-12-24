<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClassMemberController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseAssignmentController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\JoinClassroomController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReminderRuleController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\TaskController;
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

            Route::get('/semester', [SemesterController::class, 'index'])->name('classes.semesters.index');
            Route::get('/semester/buat', [SemesterController::class, 'create'])->name('classes.semesters.create');
            Route::post('/semester', [SemesterController::class, 'store'])->name('classes.semesters.store');
            Route::get('/semester/{semester}/edit', [SemesterController::class, 'edit'])->name('classes.semesters.edit');
            Route::put('/semester/{semester}', [SemesterController::class, 'update'])->name('classes.semesters.update');
            Route::get('/semester/{semester}/aktifkan', [SemesterController::class, 'confirmActivate'])->name('classes.semesters.activate.confirm');
            Route::patch('/semester/{semester}/aktifkan', [SemesterController::class, 'activate'])->name('classes.semesters.activate');
            Route::get('/semester/{semester}/akhiri', [SemesterController::class, 'confirmArchive'])->name('classes.semesters.archive.confirm');
            Route::patch('/semester/{semester}/akhiri', [SemesterController::class, 'archive'])->name('classes.semesters.archive');

            Route::get('/mata-kuliah', [CourseController::class, 'index'])->name('classes.courses.index');
            Route::get('/mata-kuliah/buat', [CourseController::class, 'create'])->name('classes.courses.create');
            Route::post('/mata-kuliah', [CourseController::class, 'store'])->name('classes.courses.store');
            Route::get('/mata-kuliah/{course}', [CourseController::class, 'show'])->name('classes.courses.show');
            Route::get('/mata-kuliah/{course}/edit', [CourseController::class, 'edit'])->name('classes.courses.edit');
            Route::put('/mata-kuliah/{course}', [CourseController::class, 'update'])->name('classes.courses.update');
            Route::get('/mata-kuliah/{course}/arsipkan', [CourseController::class, 'confirmArchive'])->name('classes.courses.archive.confirm');
            Route::patch('/mata-kuliah/{course}/arsipkan', [CourseController::class, 'archive'])->name('classes.courses.archive');
            Route::patch('/mata-kuliah/{course}/pulihkan', [CourseController::class, 'restore'])->name('classes.courses.restore');

            Route::post('/mata-kuliah/{course}/pj', [CourseAssignmentController::class, 'store'])->name('classes.courses.pj.store');
            Route::get('/mata-kuliah/{course}/pj/{assignment}/cabut', [CourseAssignmentController::class, 'confirmRevoke'])->name('classes.courses.pj.revoke.confirm');
            Route::delete('/mata-kuliah/{course}/pj/{assignment}', [CourseAssignmentController::class, 'destroy'])->name('classes.courses.pj.destroy');

            Route::get('/tugas', [TaskController::class, 'index'])->name('classes.tasks.index');
            Route::get('/tugas/buat', [TaskController::class, 'create'])->name('classes.tasks.create');
            Route::post('/tugas', [TaskController::class, 'store'])->name('classes.tasks.store');
            Route::get('/tugas/{task}', [TaskController::class, 'show'])->name('classes.tasks.show');
            Route::get('/tugas/{task}/edit', [TaskController::class, 'edit'])->name('classes.tasks.edit');
            Route::put('/tugas/{task}', [TaskController::class, 'update'])->name('classes.tasks.update');
            Route::patch('/tugas/{task}/terbitkan', [TaskController::class, 'publish'])->name('classes.tasks.publish');
            Route::get('/tugas/{task}/arsipkan', [TaskController::class, 'confirmArchive'])->name('classes.tasks.archive.confirm');
            Route::patch('/tugas/{task}/arsipkan', [TaskController::class, 'archive'])->name('classes.tasks.archive');
            Route::get('/tugas/{task}/lampiran/{attachment}', [TaskController::class, 'downloadAttachment'])->name('classes.tasks.attachments.download');

            Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('classes.announcements.index');
            Route::get('/pengumuman/buat', [AnnouncementController::class, 'create'])->name('classes.announcements.create');
            Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('classes.announcements.store');
            Route::get('/pengumuman/{announcement}', [AnnouncementController::class, 'show'])->name('classes.announcements.show');
            Route::get('/pengumuman/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('classes.announcements.edit');
            Route::put('/pengumuman/{announcement}', [AnnouncementController::class, 'update'])->name('classes.announcements.update');
            Route::patch('/pengumuman/{announcement}/terbitkan', [AnnouncementController::class, 'publish'])->name('classes.announcements.publish');
            Route::get('/pengumuman/{announcement}/arsipkan', [AnnouncementController::class, 'confirmArchive'])->name('classes.announcements.archive.confirm');
            Route::patch('/pengumuman/{announcement}/arsipkan', [AnnouncementController::class, 'archive'])->name('classes.announcements.archive');
            Route::get('/pengumuman/{announcement}/lampiran/{attachment}', [AnnouncementController::class, 'downloadAttachment'])->name('classes.announcements.attachments.download');

            Route::get('/dokumen', [DocumentController::class, 'index'])->name('classes.documents.index');
            Route::get('/dokumen/buat', [DocumentController::class, 'create'])->name('classes.documents.create');
            Route::post('/dokumen', [DocumentController::class, 'store'])->name('classes.documents.store');
            Route::get('/dokumen/{document}/edit', [DocumentController::class, 'edit'])->name('classes.documents.edit');
            Route::put('/dokumen/{document}', [DocumentController::class, 'update'])->name('classes.documents.update');
            Route::get('/dokumen/{document}/arsipkan', [DocumentController::class, 'confirmArchive'])->name('classes.documents.archive.confirm');
            Route::patch('/dokumen/{document}/arsipkan', [DocumentController::class, 'archive'])->name('classes.documents.archive');
            Route::patch('/dokumen/{documentId}/pulihkan', [DocumentController::class, 'restore'])->whereNumber('documentId')->name('classes.documents.restore');
            Route::get('/dokumen/{documentId}/unduh', [DocumentController::class, 'download'])->whereNumber('documentId')->name('classes.documents.download');

            Route::get('/acara', [EventController::class, 'index'])->name('classes.events.index');
            Route::get('/acara/buat', [EventController::class, 'create'])->name('classes.events.create');
            Route::post('/acara', [EventController::class, 'store'])->name('classes.events.store');
            Route::get('/acara/{eventId}', [EventController::class, 'show'])->whereNumber('eventId')->name('classes.events.show');
            Route::get('/acara/{event}/edit', [EventController::class, 'edit'])->name('classes.events.edit');
            Route::put('/acara/{event}', [EventController::class, 'update'])->name('classes.events.update');
            Route::get('/acara/{event}/arsipkan', [EventController::class, 'confirmArchive'])->name('classes.events.archive.confirm');
            Route::patch('/acara/{event}/arsipkan', [EventController::class, 'archive'])->name('classes.events.archive');
            Route::patch('/acara/{eventId}/pulihkan', [EventController::class, 'restore'])->whereNumber('eventId')->name('classes.events.restore');

            Route::get('/kalender', [CalendarController::class, 'index'])->name('classes.calendar.index');

            Route::get('/pengingat', [ReminderRuleController::class, 'index'])->name('classes.reminders.index');
            Route::put('/pengingat', [ReminderRuleController::class, 'update'])->name('classes.reminders.update');
        });

    Route::get('/pengaturan-saya', ProfileSettingsController::class)->name('profile.edit');
    Route::patch('/pengaturan-saya/notifikasi/{membership}', [NotificationSettingsController::class, 'update'])
        ->whereNumber('membership')
        ->name('profile.notifications.update');
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions/current', [PushSubscriptionController::class, 'destroyCurrent'])->name('push-subscriptions.destroy-current');
    Route::post('/push-subscriptions/test', [PushSubscriptionController::class, 'sendTest'])->name('push-subscriptions.test');
});
