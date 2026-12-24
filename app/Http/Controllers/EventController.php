<?php

namespace App\Http\Controllers;

use App\Actions\Event\ArchiveEvent;
use App\Actions\Event\CreateEvent;
use App\Actions\Event\RestoreEvent;
use App\Actions\Event\UpdateEvent;
use App\Enums\EventType;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Event;
use App\Models\Semester;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        $classroom = $class;
        Gate::authorize('viewAny', [Event::class, $classroom]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($classroom);
        $semesters = $classroom->semesters()->get();
        $activeSemester = $classroom->activeSemester()->first();

        $selectedSemester = $this->resolveSelectedSemester($request, $classroom, $semesters, $activeSemester);
        $selectedType = EventType::tryFrom((string) $request->query('jenis', ''));
        $showArchived = $isAdmin && $request->boolean('arsip');

        $baseQuery = Event::query()
            ->where('class_id', $classroom->getKey())
            ->when($selectedSemester !== null, fn ($q) => $q->where('semester_id', $selectedSemester->getKey()))
            ->when($selectedType !== null, fn ($q) => $q->where('type', $selectedType->value))
            ->with(['course', 'semester', 'creator']);

        $upcomingEvents = collect();
        $pastEvents = collect();
        $archivedEvents = collect();

        if ($showArchived) {
            $archivedEvents = (clone $baseQuery)
                ->onlyTrashed()
                ->latest('deleted_at')
                ->get();
        } else {
            $upcomingEvents = (clone $baseQuery)
                ->notFinished()
                ->orderBy('starts_at')
                ->get();

            $pastEvents = (clone $baseQuery)
                ->finished()
                ->orderByDesc('starts_at')
                ->get();
        }

        $canCreate = $classroom->isActive()
            && $selectedSemester !== null
            && ! $selectedSemester->isArchived()
            && ($isAdmin || $this->manageableCoursesForSemester($user, $classroom, $selectedSemester)->isNotEmpty());

        return view('events.index', [
            'classroom' => $classroom,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'selectedType' => $selectedType?->value ?? '',
            'showArchived' => $showArchived,
            'types' => EventType::cases(),
            'upcomingEvents' => $upcomingEvents,
            'pastEvents' => $pastEvents,
            'archivedEvents' => $archivedEvents,
            'isAdmin' => $isAdmin,
            'canCreate' => $canCreate,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function create(Request $request, Classroom $class): View
    {
        $classroom = $class;
        $user = $request->user();
        $isAdmin = $user->isAdminOf($classroom);
        $semesters = $classroom->semesters()
            ->whereIn('status', ['upcoming', 'active'])
            ->get();

        $requestedSemesterId = $request->integer('semester');
        $selectedSemester = $requestedSemesterId > 0
            ? $semesters->firstWhere('id', $requestedSemesterId)
            : ($classroom->activeSemester()->first() ?? $semesters->first());

        $courses = $selectedSemester !== null
            ? ($isAdmin
                ? $selectedSemester->courses()->whereNull('archived_at')->with('semester')->orderBy('name')->get()
                : $this->manageableCoursesForSemester($user, $classroom, $selectedSemester))
            : collect();

        Gate::authorize('create', [
            Event::class,
            $classroom,
            $selectedSemester,
            $isAdmin ? null : $courses->first(),
        ]);

        return view('events.create', [
            'classroom' => $classroom,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'courses' => $courses,
            'types' => EventType::cases(),
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(StoreEventRequest $request, Classroom $class, CreateEvent $createEvent): RedirectResponse
    {
        $classroom = $class;
        $validated = $request->validated();

        $event = $createEvent->execute(
            classroom: $classroom,
            semester: $request->semester(),
            course: $request->course(),
            user: $request->user(),
            data: [
                'type' => $validated['type'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'starts_at' => $request->startsAtUtc(),
                'ends_at' => $request->endsAtUtc(),
                'location' => $validated['location'] ?? null,
                'show_countdown' => (bool) ($validated['show_countdown'] ?? false),
            ],
        );

        return redirect()
            ->route('classes.events.show', [$classroom, $event])
            ->with('status', 'Acara berhasil dibuat.');
    }

    public function show(Request $request, Classroom $class, int $eventId): View
    {
        $classroom = $class;
        $event = Event::withTrashed()
            ->where('class_id', $classroom->getKey())
            ->with(['course', 'semester', 'creator'])
            ->findOrFail($eventId);

        Gate::authorize('view', [$event, $classroom]);

        return view('events.show', [
            'classroom' => $classroom,
            'event' => $event,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function edit(Request $request, Classroom $class, Event $event): View
    {
        $classroom = $class;
        $event->load(['semester', 'course']);
        Gate::authorize('update', [$event, $classroom]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($classroom);
        $courses = $isAdmin
            ? $event->semester->courses()->whereNull('archived_at')->orderBy('name')->get()
            : $this->manageableCoursesForSemester($user, $classroom, $event->semester);

        return view('events.edit', [
            'classroom' => $classroom,
            'event' => $event,
            'courses' => $courses,
            'types' => EventType::cases(),
            'isAdmin' => $isAdmin,
            'timezone' => (string) config('classhub.timezone', 'Asia/Jakarta'),
        ]);
    }

    public function update(UpdateEventRequest $request, Classroom $class, Event $event, UpdateEvent $updateEvent): RedirectResponse
    {
        $classroom = $class;
        $validated = $request->validated();

        $updateEvent->execute(
            classroom: $classroom,
            event: $event,
            course: $request->course(),
            user: $request->user(),
            data: [
                'type' => $validated['type'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'starts_at' => $request->startsAtUtc(),
                'ends_at' => $request->endsAtUtc(),
                'location' => $validated['location'] ?? null,
                'show_countdown' => (bool) ($validated['show_countdown'] ?? false),
            ],
        );

        return redirect()
            ->route('classes.events.show', [$classroom, $event])
            ->with('status', 'Acara berhasil diperbarui.');
    }

    public function confirmArchive(Classroom $class, Event $event): View
    {
        $classroom = $class;
        $event->load(['semester', 'course']);
        Gate::authorize('delete', [$event, $classroom]);

        return view('events.archive', [
            'classroom' => $classroom,
            'event' => $event,
        ]);
    }

    public function archive(Request $request, Classroom $class, Event $event, ArchiveEvent $archiveEvent): RedirectResponse
    {
        $classroom = $class;
        $event->load(['semester', 'course']);
        Gate::authorize('delete', [$event, $classroom]);

        $archiveEvent->execute($classroom, $event, $request->user());

        return redirect()
            ->route('classes.events.index', [$classroom, 'semester' => $event->semester_id])
            ->with('status', 'Acara berhasil diarsipkan.');
    }

    public function restore(Request $request, Classroom $class, int $eventId, RestoreEvent $restoreEvent): RedirectResponse
    {
        $classroom = $class;
        $event = Event::withTrashed()
            ->where('class_id', $classroom->getKey())
            ->with(['semester', 'course'])
            ->findOrFail($eventId);

        Gate::authorize('restore', [$event, $classroom]);

        $restoreEvent->execute($classroom, $event, $request->user());

        return redirect()
            ->route('classes.events.index', [$classroom, 'semester' => $event->semester_id])
            ->with('status', 'Acara berhasil dipulihkan.');
    }

    /**
     * @param  Collection<int, Semester>  $semesters
     */
    private function resolveSelectedSemester(
        Request $request,
        Classroom $classroom,
        Collection $semesters,
        ?Semester $activeSemester,
    ): ?Semester {
        $requestedId = $request->integer('semester');
        if ($requestedId > 0) {
            $found = $semesters->firstWhere('id', $requestedId);
            if ($found === null) {
                abort(404);
            }

            return $found;
        }

        return $activeSemester ?? $semesters->first();
    }

    /**
     * @return Collection<int, Course>
     */
    private function manageableCoursesForSemester($user, Classroom $classroom, Semester $semester): Collection
    {
        return Course::query()
            ->where('class_id', $classroom->getKey())
            ->where('semester_id', $semester->getKey())
            ->whereNull('archived_at')
            ->with(['semester', 'classroom'])
            ->orderBy('name')
            ->get()
            ->filter(fn (Course $course): bool => $user->canManageCourse($course))
            ->values();
    }
}
