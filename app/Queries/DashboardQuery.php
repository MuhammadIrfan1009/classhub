<?php

namespace App\Queries;

use App\Enums\AnnouncementPriority;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Event;
use App\Models\Semester;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardQuery
{
    /**
     * @return array{
     *     classroom: Classroom,
     *     activeSemester: Semester|null,
     *     highlightedAnnouncements: Collection<int, Announcement>,
     *     recentAnnouncements: Collection<int, Announcement>,
     *     upcomingTasks: Collection<int, Task>,
     *     upcomingEvents: Collection<int, Event>,
     *     activeMembersCount: int,
     *     isAdmin: bool,
     *     recentActivities: Collection<int, array{summary: string, time: string}>|null
     * }
     */
    public function for(Classroom $classroom, User $user): array
    {
        $classroom->loadCount('activeMembers');
        $activeSemester = $classroom->activeSemester()->first();
        $isAdmin = $user->isAdminOf($classroom);

        $highlightedAnnouncements = collect();
        $recentAnnouncements = collect();
        $upcomingTasks = collect();
        $upcomingEvents = collect();

        if ($activeSemester !== null) {
            $highlightedAnnouncements = Announcement::query()
                ->where('class_id', $classroom->getKey())
                ->where('semester_id', $activeSemester->getKey())
                ->visibleToMembers()
                ->where(function ($q): void {
                    $q->where('is_pinned', true)
                        ->orWhere('priority', AnnouncementPriority::Emergency->value);
                })
                ->with('course')
                ->orderByDesc('is_pinned')
                ->orderByEffectivePublish()
                ->limit(5)
                ->get();

            $recentAnnouncements = Announcement::query()
                ->where('class_id', $classroom->getKey())
                ->where('semester_id', $activeSemester->getKey())
                ->visibleToMembers()
                ->with('course')
                ->orderByDesc('is_pinned')
                ->orderByEffectivePublish()
                ->limit(5)
                ->get();

            $upcomingTasks = Task::query()
                ->where('class_id', $classroom->getKey())
                ->where('status', TaskStatus::Published->value)
                ->where('deadline_at', '>', now())
                ->whereHas('course', fn ($q) => $q->where('semester_id', $activeSemester->getKey())->whereNull('archived_at'))
                ->with('course')
                ->orderBy('deadline_at')
                ->limit(5)
                ->get();

            $upcomingEvents = Event::query()
                ->where('class_id', $classroom->getKey())
                ->where('semester_id', $activeSemester->getKey())
                ->where('show_countdown', true)
                ->where(fn ($q) => $q->whereNull('course_id')->orWhereHas('course', fn ($cq) => $cq->whereNull('archived_at')))
                ->notFinished()
                ->with('course')
                ->orderBy('starts_at')
                ->limit(5)
                ->get();
        }

        $recentActivities = null;
        if ($isAdmin) {
            $timezone = (string) config('classhub.timezone', 'Asia/Jakarta');

            $recentActivities = $classroom->activityLogs()
                ->with('user')
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (ActivityLog $log): array => [
                    'summary' => $this->formatActivity($log),
                    'time' => $log->created_at
                        ? $log->created_at->timezone($timezone)->format('d M Y H:i').' WIB'
                        : '',
                ]);
        }

        return [
            'classroom' => $classroom,
            'activeSemester' => $activeSemester,
            'highlightedAnnouncements' => $highlightedAnnouncements,
            'recentAnnouncements' => $recentAnnouncements,
            'upcomingTasks' => $upcomingTasks,
            'upcomingEvents' => $upcomingEvents,
            'activeMembersCount' => (int) $classroom->active_members_count,
            'isAdmin' => $isAdmin,
            'recentActivities' => $recentActivities,
        ];
    }

    private function formatActivity(ActivityLog $log): string
    {
        $actor = $log->user?->name ?? 'Sistem';

        return match ($log->action) {
            'class.created' => "{$actor} membuat kelas.",
            'class.updated' => "{$actor} memperbarui profil kelas.",
            'class.activated' => "{$actor} mengaktifkan kembali kelas.",
            'class.deactivated' => "{$actor} menonaktifkan kelas.",
            'invitation.created' => "{$actor} membuat kode undangan baru.",
            'invitation.regenerated' => "{$actor} memperbarui kode undangan dan menonaktifkan kode lama.",
            'invitation.deactivated' => "{$actor} menonaktifkan kode undangan.",
            'member.joined' => "{$actor} bergabung ke kelas.",
            'member.rejoined' => "{$actor} bergabung kembali ke kelas.",
            'member.join_requested' => "{$actor} mengajukan permintaan bergabung ke kelas.",
            'member.rejoin_requested' => "{$actor} mengajukan permintaan bergabung kembali ke kelas.",
            'member.approved' => "{$actor} menyetujui permintaan bergabung anggota.",
            'member.rejected' => "{$actor} menolak permintaan bergabung anggota.",
            'member.removed' => "{$actor} mengeluarkan seorang anggota dari kelas.",
            'member.left' => "{$actor} keluar dari kelas.",
            'semester.created' => "{$actor} menambahkan semester baru.",
            'semester.updated' => "{$actor} memperbarui data semester.",
            'semester.activated' => "{$actor} mengaktifkan semester baru.",
            'semester.archived' => "{$actor} mengakhiri dan mengarsipkan semester aktif.",
            'course.created' => "{$actor} menambahkan mata kuliah baru.",
            'course.updated' => "{$actor} memperbarui mata kuliah dan jadwal.",
            'course.archived' => "{$actor} mengarsipkan mata kuliah.",
            'course.restored' => "{$actor} memulihkan mata kuliah dari arsip.",
            'course_assignment.assigned' => "{$actor} menunjuk PJ mata kuliah.",
            'course_assignment.revoked' => "{$actor} mencabut penugasan PJ mata kuliah.",
            'task.created' => "{$actor} membuat draf tugas baru.",
            'task.published' => "{$actor} menerbitkan tugas.",
            'task.updated' => "{$actor} memperbarui tugas.",
            'task.archived' => "{$actor} mengarsipkan tugas.",
            'announcement.created' => "{$actor} membuat draf pengumuman baru.",
            'announcement.scheduled' => "{$actor} menjadwalkan pengumuman.",
            'announcement.published' => "{$actor} menerbitkan pengumuman.",
            'announcement.updated' => "{$actor} memperbarui pengumuman.",
            'announcement.archived' => "{$actor} mengarsipkan pengumuman.",
            'document.created' => "{$actor} menambahkan dokumen baru.",
            'document.updated' => "{$actor} memperbarui dokumen.",
            'document.archived' => "{$actor} mengarsipkan dokumen.",
            'document.restored' => "{$actor} memulihkan dokumen dari arsip.",
            'event.created' => "{$actor} menambahkan acara baru.",
            'event.updated' => "{$actor} memperbarui acara.",
            'event.archived' => "{$actor} mengarsipkan acara.",
            'event.restored' => "{$actor} memulihkan acara dari arsip.",
            'reminder_rule.updated' => "{$actor} memperbarui aturan pengingat otomatis.",
            default => "{$actor} melakukan perubahan pada data kelas.",
        };
    }
}
