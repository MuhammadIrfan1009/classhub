<?php

namespace App\Http\Controllers;

use App\Actions\Announcement\ArchiveAnnouncement;
use App\Actions\Announcement\CreateAnnouncement;
use App\Actions\Announcement\PublishAnnouncement;
use App\Actions\Announcement\UpdateAnnouncement;
use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Enums\AttachmentType;
use App\Enums\SemesterStatus;
use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use App\Http\Requests\Announcement\UpdateAnnouncementRequest;
use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\Classroom;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        Gate::authorize('viewAny', [Announcement::class, $class]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($class);
        $semesters = $class->semesters()->orderByDesc('number')->get();

        $selectedSemesterId = $request->integer('semester') ?: null;
        $selectedSemester = $selectedSemesterId
            ? $semesters->firstWhere('id', $selectedSemesterId)
            : ($semesters->firstWhere('status', SemesterStatus::Active) ?? $semesters->first());

        $selectedCategory = (string) $request->query('kategori', '');
        $selectedStatus = (string) $request->query('status', '');

        $manageableCourses = $this->manageableCoursesFor($class, $user);
        $canCreate = $class->isActive() && ($isAdmin
            ? $semesters->contains(fn ($s) => ! $s->isArchived())
            : $manageableCourses->isNotEmpty());

        $announcements = collect();
        if ($selectedSemester !== null) {
            $query = Announcement::query()
                ->where('class_id', $class->getKey())
                ->where('semester_id', $selectedSemester->getKey())
                ->with(['course', 'semester', 'classroom', 'creator']);

            if ($selectedCategory !== '' && AnnouncementCategory::tryFrom($selectedCategory) !== null) {
                $query->where('category', $selectedCategory);
            }

            if ($selectedStatus === 'arsip') {
                $query->where('status', AnnouncementStatus::Archived->value)
                    ->orderByEffectivePublish();
            } elseif ($selectedStatus === 'draf' && ($isAdmin || $manageableCourses->isNotEmpty())) {
                $query->where(function ($q): void {
                    $q->where('status', AnnouncementStatus::Draft->value)
                        ->orWhere(function ($s): void {
                            $s->where('status', AnnouncementStatus::Scheduled->value)
                                ->where(function ($t): void {
                                    $t->whereNull('publish_at')->orWhere('publish_at', '>', now());
                                });
                        });
                });

                if (! $isAdmin) {
                    $query->whereIn('course_id', $manageableCourses->pluck('id')->all())
                        ->whereNotIn('category', [AnnouncementCategory::General->value, AnnouncementCategory::Emergency->value])
                        ->where('priority', '!=', AnnouncementPriority::Emergency->value)
                        ->where('is_pinned', false);
                }

                $query->orderByDesc('id');
            } else {
                $query->visibleToMembers()
                    ->orderByDesc('is_pinned')
                    ->orderByEffectivePublish();
            }

            $announcements = $query->paginate(15)->withQueryString();
        }

        return view('announcements.index', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'categories' => AnnouncementCategory::cases(),
            'selectedCategory' => $selectedCategory,
            'selectedStatus' => $selectedStatus,
            'announcements' => $announcements,
            'canCreate' => $canCreate,
            'canFilterDraft' => $isAdmin || $manageableCourses->isNotEmpty(),
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function create(Request $request, Classroom $class): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdminOf($class);
        $manageableCourses = $this->manageableCoursesFor($class, $user);

        if (! $class->isActive() || (! $isAdmin && $manageableCourses->isEmpty())) {
            abort(403);
        }

        $semesters = $class->semesters()
            ->where('status', '!=', SemesterStatus::Archived->value)
            ->orderByDesc('number')
            ->get();

        if ($semesters->isEmpty()) {
            abort(403);
        }

        $courses = $isAdmin
            ? $class->courses()
                ->with('semester')
                ->whereNull('archived_at')
                ->whereIn('semester_id', $semesters->pluck('id'))
                ->orderBy('name')
                ->get()
            : $manageableCourses;

        return view('announcements.create', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemesterId' => $request->integer('semester') ?: ($semesters->firstWhere('status', SemesterStatus::Active)?->id ?? $semesters->first()->id),
            'courses' => $courses,
            'categories' => $isAdmin
                ? AnnouncementCategory::cases()
                : array_values(array_filter(AnnouncementCategory::cases(), fn ($c) => $c->allowedForPj())),
            'priorities' => $isAdmin
                ? AnnouncementPriority::cases()
                : [AnnouncementPriority::Normal, AnnouncementPriority::Important],
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(StoreAnnouncementRequest $request, Classroom $class, CreateAnnouncement $action): RedirectResponse
    {
        $announcement = $action->execute(
            classroom: $class,
            semester: $request->semester(),
            course: $request->course(),
            user: $request->user(),
            data: $request->safe()->except(['semester_id', 'course_id', 'publish_mode', 'publish_at', 'is_pinned', 'attachments']),
            publishMode: $request->validated('publish_mode'),
            publishAt: $request->publishAtUtc(),
            isPinned: $request->user()->can('pin', [Announcement::class, $class]) && $request->boolean('is_pinned'),
            attachments: $request->validated('attachments', []),
        );

        return redirect()
            ->route('classes.announcements.show', [$class, $announcement])
            ->with('status', 'Pengumuman berhasil disimpan.');
    }

    public function show(Classroom $class, Announcement $announcement): View
    {
        $announcement->load(['semester', 'course', 'classroom', 'attachments', 'creator']);

        Gate::authorize('view', [$announcement, $class]);

        return view('announcements.show', [
            'classroom' => $class,
            'announcement' => $announcement,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function edit(Request $request, Classroom $class, Announcement $announcement): View
    {
        $announcement->load(['semester', 'course', 'classroom', 'attachments']);

        Gate::authorize('update', [$announcement, $class]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($class);

        $courses = $isAdmin
            ? $class->courses()
                ->where('semester_id', $announcement->semester_id)
                ->whereNull('archived_at')
                ->orderBy('name')
                ->get()
            : $this->manageableCoursesFor($class, $user)
                ->where('semester_id', $announcement->semester_id)
                ->values();

        return view('announcements.edit', [
            'classroom' => $class,
            'announcement' => $announcement,
            'courses' => $courses,
            'categories' => $isAdmin
                ? AnnouncementCategory::cases()
                : array_values(array_filter(AnnouncementCategory::cases(), fn ($c) => $c->allowedForPj())),
            'priorities' => $isAdmin
                ? AnnouncementPriority::cases()
                : [AnnouncementPriority::Normal, AnnouncementPriority::Important],
            'isAdmin' => $isAdmin,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function update(
        UpdateAnnouncementRequest $request,
        Classroom $class,
        Announcement $announcement,
        UpdateAnnouncement $action,
    ): RedirectResponse {
        $isPinned = $request->user()->can('pin', [Announcement::class, $class])
            ? $request->boolean('is_pinned')
            : null;

        $action->execute(
            classroom: $class,
            announcement: $announcement,
            course: $request->course(),
            user: $request->user(),
            data: $request->safe()->except(['course_id', 'publish_mode', 'publish_at', 'is_pinned', 'attachments', 'remove_attachment_ids']),
            publishMode: $request->validated('publish_mode'),
            publishAt: $request->publishAtUtc(),
            isPinned: $isPinned,
            newAttachments: $request->validated('attachments', []),
            removeAttachmentIds: array_map('intval', $request->validated('remove_attachment_ids', [])),
        );

        return redirect()
            ->route('classes.announcements.show', [$class, $announcement])
            ->with('status', 'Pengumuman berhasil diperbarui.');
    }

    public function publish(Request $request, Classroom $class, Announcement $announcement, PublishAnnouncement $action): RedirectResponse
    {
        $announcement->load(['semester', 'course', 'classroom']);
        Gate::authorize('publish', [$announcement, $class]);

        $action->execute($class, $announcement, $request->user());

        return redirect()
            ->route('classes.announcements.show', [$class, $announcement])
            ->with('status', 'Pengumuman berhasil diterbitkan.');
    }

    public function confirmArchive(Classroom $class, Announcement $announcement): View
    {
        $announcement->load(['semester', 'course', 'classroom']);
        Gate::authorize('archive', [$announcement, $class]);

        return view('announcements.archive', [
            'classroom' => $class,
            'announcement' => $announcement,
        ]);
    }

    public function archive(Request $request, Classroom $class, Announcement $announcement, ArchiveAnnouncement $action): RedirectResponse
    {
        $announcement->load(['semester', 'course', 'classroom']);
        Gate::authorize('archive', [$announcement, $class]);

        $action->execute($class, $announcement, $request->user());

        return redirect()
            ->route('classes.announcements.index', $class)
            ->with('status', 'Pengumuman berhasil diarsipkan.');
    }

    public function downloadAttachment(
        Classroom $class,
        Announcement $announcement,
        AnnouncementAttachment $attachment,
    ): StreamedResponse {
        if ($attachment->announcement_id !== $announcement->getKey() || $attachment->class_id !== $class->getKey()) {
            abort(404);
        }

        $announcement->load(['semester', 'course', 'classroom']);
        Gate::authorize('downloadAttachment', [$announcement, $class]);

        if ($attachment->type !== AttachmentType::File
            || $attachment->path === null
            || ! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        $extension = pathinfo($attachment->path, PATHINFO_EXTENSION);
        $baseName = preg_replace('/[^\w\s.\-]/u', '_', $attachment->title) ?: 'lampiran';
        $downloadName = $extension !== '' && ! str_ends_with(strtolower($baseName), '.'.strtolower($extension))
            ? Str::limit($baseName, 200, '').'.'.$extension
            : Str::limit($baseName, 200, '');

        return Storage::disk('local')->download($attachment->path, $downloadName);
    }

    /**
     * @return Collection<int, Course>
     */
    private function manageableCoursesFor(Classroom $classroom, mixed $user): Collection
    {
        if ($user === null || ! $classroom->isActive()) {
            return collect();
        }

        return $classroom->courses()
            ->whereNull('archived_at')
            ->whereHas('semester', fn ($q) => $q->where('status', '!=', SemesterStatus::Archived->value))
            ->with(['semester', 'classroom'])
            ->orderBy('name')
            ->get()
            ->filter(fn (Course $course): bool => $user->canManageCourse($course))
            ->values();
    }
}
