<?php

namespace App\Http\Controllers;

use App\Actions\Classroom\CreateClassroom;
use App\Actions\Classroom\ToggleClassroomStatus;
use App\Actions\Classroom\UpdateClassroom;
use App\Enums\MemberStatus;
use App\Http\Requests\Classroom\StoreClassroomRequest;
use App\Http\Requests\Classroom\UpdateClassroomRequest;
use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $classes = $request->user()
            ->classes()
            ->wherePivot('status', MemberStatus::Active->value)
            ->withCount('activeMembers')
            ->orderBy('classes.name')
            ->paginate(12);

        $pendingClasses = $request->user()
            ->classes()
            ->wherePivot('status', MemberStatus::Pending->value)
            ->orderBy('classes.name')
            ->get();

        return view('classes.index', [
            'classes' => $classes,
            'pendingClasses' => $pendingClasses,
            'canCreateClass' => $request->user()->can('create', Classroom::class),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Classroom::class);

        return view('classes.create');
    }

    public function store(StoreClassroomRequest $request, CreateClassroom $action): RedirectResponse
    {
        $classroom = $action->execute(
            user: $request->user(),
            data: $request->safe()->except(['photo']),
            photo: $request->file('photo'),
        );

        return redirect()
            ->route('classes.show', $classroom)
            ->with('status', 'Kelas berhasil dibuat.');
    }

    public function show(Request $request, Classroom $class): View
    {
        Gate::authorize('view', $class);

        $class->loadCount('activeMembers');

        return view('classes.show', [
            'classroom' => $class,
            'membership' => $request->attributes->get('class_membership'),
        ]);
    }

    public function edit(Classroom $class): View
    {
        Gate::authorize('toggleStatus', $class);

        return view('classes.settings', [
            'classroom' => $class,
        ]);
    }

    public function update(UpdateClassroomRequest $request, Classroom $class, UpdateClassroom $action): RedirectResponse
    {
        $action->execute(
            classroom: $class,
            user: $request->user(),
            data: $request->safe()->except(['photo', 'remove_photo']),
            photo: $request->file('photo'),
            removePhoto: $request->boolean('remove_photo'),
        );

        return redirect()
            ->route('classes.settings.edit', $class)
            ->with('status', 'Profil kelas berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Classroom $class, ToggleClassroomStatus $action): RedirectResponse
    {
        Gate::authorize('toggleStatus', $class);

        $updated = $action->execute($class, $request->user());

        $message = $updated->isActive()
            ? 'Kelas berhasil diaktifkan kembali.'
            : 'Kelas dinonaktifkan. Data kelas sekarang bersifat hanya baca.';

        return redirect()
            ->route('classes.settings.edit', $class)
            ->with('status', $message);
    }

    public function photo(Classroom $class): StreamedResponse
    {
        Gate::authorize('view', $class);

        if ($class->photo_path === null || ! Storage::disk('local')->exists($class->photo_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($class->photo_path);
    }
}
