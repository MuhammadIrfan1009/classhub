<?php

namespace App\Http\Controllers;

use App\Actions\Course\ArchiveCourse;
use App\Actions\Course\CreateCourse;
use App\Actions\Course\RestoreCourse;
use App\Actions\Course\UpdateCourse;
use App\Enums\CourseColor;
use App\Enums\DayOfWeek;
use App\Enums\MemberStatus;
use App\Enums\SemesterStatus;
use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        Gate::authorize('viewAny', [Course::class, $class]);

        $semesters = $class->semesters()
            ->orderByDesc('number')
            ->get();

        $selectedSemesterId = $request->integer('semester') ?: null;
        $selectedSemester = $selectedSemesterId
            ? $semesters->firstWhere('id', $selectedSemesterId)
            : ($semesters->firstWhere('status', SemesterStatus::Active) ?? $semesters->first());

        $showArchived = $request->boolean('arsip');

        $courses = $selectedSemester
            ? $selectedSemester->courses()
                ->with(['schedules', 'activeAssignments.member.user'])
                ->when($showArchived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString()
            : collect();

        return view('courses.index', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'showArchived' => $showArchived,
            'courses' => $courses,
            'canCreate' => $request->user()->can('create', [Course::class, $class])
                && $semesters->contains(fn ($s) => ! $s->isArchived()),
        ]);
    }

    public function create(Request $request, Classroom $class): View
    {
        Gate::authorize('create', [Course::class, $class]);

        $editableSemesters = $class->semesters()
            ->where('status', '!=', SemesterStatus::Archived->value)
            ->orderByDesc('number')
            ->get();

        return view('courses.create', [
            'classroom' => $class,
            'semesters' => $editableSemesters,
            'selectedSemesterId' => $request->integer('semester') ?: ($editableSemesters->firstWhere('status', SemesterStatus::Active)?->id ?? $editableSemesters->first()?->id),
            'colors' => CourseColor::cases(),
            'days' => DayOfWeek::cases(),
        ]);
    }

    public function store(StoreCourseRequest $request, Classroom $class, CreateCourse $action): RedirectResponse
    {
        $course = $action->execute(
            classroom: $class,
            semester: $request->semester(),
            user: $request->user(),
            data: $request->safe()->except(['semester_id', 'schedules']),
            schedules: $request->validated('schedules', []),
        );

        return redirect()
            ->route('classes.courses.show', [$class, $course])
            ->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function show(Request $request, Classroom $class, Course $course): View
    {
        Gate::authorize('view', [$course, $class]);

        $course->load(['semester', 'schedules', 'activeAssignments.member.user', 'documents']);

        $eligibleMembers = collect();
        if ($request->user()->can('assign', [CourseAssignment::class, $course, $class])) {
            $assignedMemberIds = $course->activeAssignments->pluck('class_member_id')->all();

            $eligibleMembers = $class->members()
                ->with('user')
                ->where('status', MemberStatus::Active->value)
                ->when($assignedMemberIds !== [], fn ($q) => $q->whereNotIn('id', $assignedMemberIds))
                ->get()
                ->sortBy(fn ($member) => $member->user->name)
                ->values();
        }

        return view('courses.show', [
            'classroom' => $class,
            'course' => $course,
            'eligibleMembers' => $eligibleMembers,
        ]);
    }

    public function edit(Classroom $class, Course $course): View
    {
        Gate::authorize('update', [$course, $class]);

        $course->load(['semester', 'schedules']);

        return view('courses.edit', [
            'classroom' => $class,
            'course' => $course,
            'colors' => CourseColor::cases(),
            'days' => DayOfWeek::cases(),
        ]);
    }

    public function update(UpdateCourseRequest $request, Classroom $class, Course $course, UpdateCourse $action): RedirectResponse
    {
        $action->execute(
            classroom: $class,
            course: $course,
            user: $request->user(),
            data: $request->safe()->except(['schedules']),
            schedules: $request->validated('schedules', []),
        );

        return redirect()
            ->route('classes.courses.show', [$class, $course])
            ->with('status', 'Data mata kuliah dan jadwal berhasil diperbarui.');
    }

    public function confirmArchive(Classroom $class, Course $course): View
    {
        Gate::authorize('archive', [$course, $class]);

        $course->load('semester');

        return view('courses.archive', [
            'classroom' => $class,
            'course' => $course,
        ]);
    }

    public function archive(Request $request, Classroom $class, Course $course, ArchiveCourse $action): RedirectResponse
    {
        Gate::authorize('archive', [$course, $class]);

        $action->execute($class, $course, $request->user());

        return redirect()
            ->route('classes.courses.index', [$class, 'semester' => $course->semester_id])
            ->with('status', 'Mata kuliah berhasil diarsipkan.');
    }

    public function restore(Request $request, Classroom $class, Course $course, RestoreCourse $action): RedirectResponse
    {
        Gate::authorize('restore', [$course, $class]);

        $action->execute($class, $course, $request->user());

        return redirect()
            ->route('classes.courses.index', [$class, 'semester' => $course->semester_id])
            ->with('status', 'Mata kuliah berhasil dipulihkan.');
    }
}
