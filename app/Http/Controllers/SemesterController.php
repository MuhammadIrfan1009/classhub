<?php

namespace App\Http\Controllers;

use App\Actions\Semester\ActivateSemester;
use App\Actions\Semester\ArchiveActiveSemester;
use App\Actions\Semester\CreateSemester;
use App\Actions\Semester\UpdateSemester;
use App\Enums\SemesterTerm;
use App\Http\Requests\Semester\StoreSemesterRequest;
use App\Http\Requests\Semester\UpdateSemesterRequest;
use App\Models\Classroom;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        Gate::authorize('viewAny', [Semester::class, $class]);

        $semesters = $class->semesters()
            ->orderByDesc('number')
            ->paginate(15);

        return view('semesters.index', [
            'classroom' => $class,
            'semesters' => $semesters,
            'canManage' => $request->user()->can('create', [Semester::class, $class]),
        ]);
    }

    public function create(Classroom $class): View
    {
        Gate::authorize('create', [Semester::class, $class]);

        return view('semesters.create', [
            'classroom' => $class,
            'terms' => SemesterTerm::cases(),
        ]);
    }

    public function store(StoreSemesterRequest $request, Classroom $class, CreateSemester $action): RedirectResponse
    {
        $action->execute($class, $request->user(), $request->validated());

        return redirect()
            ->route('classes.semesters.index', $class)
            ->with('status', 'Semester baru berhasil ditambahkan.');
    }

    public function edit(Classroom $class, Semester $semester): View
    {
        Gate::authorize('update', [$semester, $class]);

        return view('semesters.edit', [
            'classroom' => $class,
            'semester' => $semester,
            'terms' => SemesterTerm::cases(),
        ]);
    }

    public function update(UpdateSemesterRequest $request, Classroom $class, Semester $semester, UpdateSemester $action): RedirectResponse
    {
        $action->execute($class, $semester, $request->user(), $request->validated());

        return redirect()
            ->route('classes.semesters.index', $class)
            ->with('status', 'Data semester berhasil diperbarui.');
    }

    public function confirmActivate(Classroom $class, Semester $semester): View
    {
        Gate::authorize('activate', [$semester, $class]);

        $currentActive = $class->activeSemester()->first();

        return view('semesters.activate', [
            'classroom' => $class,
            'semester' => $semester,
            'currentActive' => $currentActive,
        ]);
    }

    public function activate(Request $request, Classroom $class, Semester $semester, ActivateSemester $action): RedirectResponse
    {
        Gate::authorize('activate', [$semester, $class]);

        $expected = $request->input('expected_active_semester_id');
        $expectedId = ($expected === null || $expected === '') ? null : (int) $expected;

        $action->execute($class, $semester, $request->user(), $expectedId);

        return redirect()
            ->route('classes.semesters.index', $class)
            ->with('status', 'Semester berhasil diaktifkan.');
    }

    public function confirmArchive(Classroom $class, Semester $semester): View
    {
        Gate::authorize('archive', [$semester, $class]);

        return view('semesters.archive', [
            'classroom' => $class,
            'semester' => $semester,
        ]);
    }

    public function archive(Request $request, Classroom $class, Semester $semester, ArchiveActiveSemester $action): RedirectResponse
    {
        Gate::authorize('archive', [$semester, $class]);

        $action->execute($class, $semester, $request->user());

        return redirect()
            ->route('classes.semesters.index', $class)
            ->with('status', 'Semester aktif berhasil diakhiri dan diarsipkan.');
    }
}
