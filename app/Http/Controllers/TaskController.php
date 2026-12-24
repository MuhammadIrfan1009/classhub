<?php

namespace App\Http\Controllers;

use App\Actions\Task\ArchiveTask;
use App\Actions\Task\CreateTask;
use App\Actions\Task\PublishTask;
use App\Actions\Task\UpdateTask;
use App\Enums\AttachmentType;
use App\Enums\SemesterStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        Gate::authorize('viewAny', [Task::class, $class]);

        $user = $request->user();
        $semesters = $class->semesters()->orderByDesc('number')->get();

        $selectedSemesterId = $request->integer('semester') ?: null;
        $selectedSemester = $selectedSemesterId
            ? $semesters->firstWhere('id', $selectedSemesterId)
            : ($semesters->firstWhere('status', SemesterStatus::Active) ?? $semesters->first());

        $courses = $selectedSemester
            ? $selectedSemester->courses()->whereNull('archived_at')->orderBy('name')->get()
            : collect();

        $selectedCourseId = $request->integer('mata_kuliah') ?: null;
        $selectedStatus = (string) $request->query('status', '');

        $manageableCourses = $this->manageableCoursesFor($class, $user);

        $tasks = collect();
        if ($selectedSemester !== null) {
            $courseIds = $courses->pluck('id')->all();
            if ($selectedCourseId !== null && in_array($selectedCourseId, $courseIds, true)) {
                $courseIds = [$selectedCourseId];
            }

            if ($courseIds !== []) {
                $query = Task::query()
                    ->where('class_id', $class->getKey())
                    ->whereIn('course_id', $courseIds)
                    ->with(['course.semester', 'course.classroom']);

                if ($selectedStatus === 'arsip') {
                    $query->where('status', TaskStatus::Archived->value)
                        ->orderByDesc('deadline_at');
                } elseif ($selectedStatus === 'draf') {
                    $manageableIds = $manageableCourses->pluck('id')->all();
                    $query->where('status', TaskStatus::Draft->value)
                        ->whereIn('course_id', $manageableIds !== [] ? $manageableIds : [0])
                        ->orderBy('deadline_at');
                } else {
                    $query->where('status', TaskStatus::Published->value);

                    if ($selectedStatus === 'baru') {
                        $query->where('published_at', '>', now()->subHours(48));
                    } elseif ($selectedStatus === 'segera') {
                        $query->where('deadline_at', '>', now())
                            ->where('deadline_at', '<', now()->addHours(72));
                    } elseif ($selectedStatus === 'selesai') {
                        $query->where('deadline_at', '<=', now());
                    }

                    $query->orderBy('deadline_at');
                }

                $tasks = $query->paginate(15)->withQueryString();
            }
        }

        return view('tasks.index', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'courses' => $courses,
            'selectedCourseId' => $selectedCourseId,
            'selectedStatus' => $selectedStatus,
            'tasks' => $tasks,
            'canCreate' => $manageableCourses->isNotEmpty(),
            'hasManageableCourses' => $manageableCourses->isNotEmpty(),
        ]);
    }

    public function create(Request $request, Classroom $class): View
    {
        $manageableCourses = $this->manageableCoursesFor($class, $request->user());
        if ($manageableCourses->isEmpty()) {
            abort(403);
        }

        return view('tasks.create', [
            'classroom' => $class,
            'courses' => $manageableCourses,
            'selectedCourseId' => $request->integer('mata_kuliah') ?: $manageableCourses->first()->id,
        ]);
    }

    public function store(StoreTaskRequest $request, Classroom $class, CreateTask $action): RedirectResponse
    {
        $data = $request->safe()->except(['course_id', 'attachments', 'publish_now', 'deadline_at']);
        $data['deadline_at'] = $request->deadlineAtUtc();

        $task = $action->execute(
            classroom: $class,
            course: $request->course(),
            user: $request->user(),
            data: $data,
            attachments: $request->validated('attachments', []),
            publishNow: $request->boolean('publish_now'),
        );

        return redirect()
            ->route('classes.tasks.show', [$class, $task])
            ->with('status', $task->isPublished() ? 'Tugas berhasil diterbitkan.' : 'Draf tugas berhasil disimpan.');
    }

    public function show(Classroom $class, Task $task): View
    {
        $task->load(['course.semester', 'course.classroom', 'attachments', 'revisions.user', 'creator']);

        Gate::authorize('view', [$task, $class]);

        return view('tasks.show', [
            'classroom' => $class,
            'task' => $task,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function edit(Classroom $class, Task $task): View
    {
        $task->load(['course.semester', 'course.classroom', 'attachments']);

        Gate::authorize('update', [$task, $class]);

        return view('tasks.edit', [
            'classroom' => $class,
            'task' => $task,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function update(UpdateTaskRequest $request, Classroom $class, Task $task, UpdateTask $action): RedirectResponse
    {
        $data = $request->safe()->except(['attachments', 'remove_attachment_ids', 'deadline_at']);
        $data['deadline_at'] = $request->deadlineAtUtc();

        $action->execute(
            classroom: $class,
            task: $task,
            user: $request->user(),
            data: $data,
            newAttachments: $request->validated('attachments', []),
            removeAttachmentIds: array_map('intval', $request->validated('remove_attachment_ids', [])),
        );

        return redirect()
            ->route('classes.tasks.show', [$class, $task])
            ->with('status', 'Tugas berhasil diperbarui.');
    }

    public function publish(Request $request, Classroom $class, Task $task, PublishTask $action): RedirectResponse
    {
        $task->load(['course.semester', 'course.classroom']);
        Gate::authorize('publish', [$task, $class]);

        $action->execute($class, $task, $request->user());

        return redirect()
            ->route('classes.tasks.show', [$class, $task])
            ->with('status', 'Tugas berhasil diterbitkan.');
    }

    public function confirmArchive(Classroom $class, Task $task): View
    {
        $task->load(['course.semester', 'course.classroom']);
        Gate::authorize('archive', [$task, $class]);

        return view('tasks.archive', [
            'classroom' => $class,
            'task' => $task,
        ]);
    }

    public function archive(Request $request, Classroom $class, Task $task, ArchiveTask $action): RedirectResponse
    {
        $task->load(['course.semester', 'course.classroom']);
        Gate::authorize('archive', [$task, $class]);

        $action->execute($class, $task, $request->user());

        return redirect()
            ->route('classes.tasks.index', $class)
            ->with('status', 'Tugas berhasil diarsipkan.');
    }

    public function downloadAttachment(Classroom $class, Task $task, TaskAttachment $attachment): StreamedResponse
    {
        if ($attachment->task_id !== $task->getKey() || $attachment->class_id !== $class->getKey()) {
            abort(404);
        }

        $task->load(['course.semester', 'course.classroom']);
        Gate::authorize('downloadAttachment', [$task, $class]);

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
