<?php

namespace App\Http\Controllers;

use App\Actions\Document\ArchiveDocument;
use App\Actions\Document\CreateDocument;
use App\Actions\Document\RestoreDocument;
use App\Actions\Document\UpdateDocument;
use App\Enums\AttachmentType;
use App\Enums\DocumentCategory;
use App\Enums\SemesterStatus;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Document;
use App\Support\AttachmentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        Gate::authorize('viewAny', [Document::class, $class]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($class);
        $semesters = $class->semesters()->orderByDesc('number')->get();

        $selectedSemesterId = $request->integer('semester') ?: null;
        $selectedSemester = $selectedSemesterId
            ? $semesters->firstWhere('id', $selectedSemesterId)
            : ($semesters->firstWhere('status', SemesterStatus::Active) ?? $semesters->first());

        $courses = $selectedSemester
            ? $selectedSemester->courses()->whereNull('archived_at')->orderBy('name')->get()
            : collect();

        $selectedCourseId = $request->integer('mata_kuliah') ?: null;
        $selectedCategory = (string) $request->query('kategori', '');
        $search = trim((string) $request->query('q', ''));
        $showArchived = $isAdmin && $request->boolean('arsip');

        $manageableCourses = $this->manageableCoursesFor($class, $user);
        $canCreate = $class->isActive() && ($isAdmin
            ? $semesters->contains(fn ($s) => ! $s->isArchived())
            : $manageableCourses->isNotEmpty());

        $documents = collect();
        if ($selectedSemester !== null) {
            $query = Document::query()
                ->where('class_id', $class->getKey())
                ->where('semester_id', $selectedSemester->getKey())
                ->with(['course.semester', 'course.classroom', 'semester', 'classroom', 'uploader']);

            if ($showArchived) {
                $query->onlyTrashed();
            }

            if ($selectedCourseId !== null) {
                $query->where('course_id', $selectedCourseId);
            }

            if ($selectedCategory !== '' && DocumentCategory::tryFrom($selectedCategory) !== null) {
                $query->where('category', $selectedCategory);
            }

            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where('title', 'ilike', "%{$escaped}%");
            }

            $documents = $query->latest('id')->paginate(15)->withQueryString();
        }

        return view('documents.index', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'courses' => $courses,
            'selectedCourseId' => $selectedCourseId,
            'categories' => DocumentCategory::cases(),
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'showArchived' => $showArchived,
            'documents' => $documents,
            'isAdmin' => $isAdmin,
            'canCreate' => $canCreate,
            'usedBytes' => $isAdmin ? AttachmentStorage::classUsedBytes($class) : null,
            'maxBytes' => $isAdmin ? AttachmentStorage::maxClassBytes() : null,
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

        return view('documents.create', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemesterId' => $request->integer('semester') ?: ($semesters->firstWhere('status', SemesterStatus::Active)?->id ?? $semesters->first()->id),
            'courses' => $courses,
            'selectedCourseId' => $request->integer('mata_kuliah') ?: null,
            'categories' => DocumentCategory::cases(),
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(StoreDocumentRequest $request, Classroom $class, CreateDocument $action): RedirectResponse
    {
        $document = $action->execute(
            classroom: $class,
            semester: $request->semester(),
            course: $request->course(),
            user: $request->user(),
            data: $request->safe()->except(['semester_id', 'course_id', 'file']),
            file: $request->file('file'),
        );

        return redirect()
            ->route('classes.documents.index', [$class, 'semester' => $document->semester_id])
            ->with('status', 'Dokumen berhasil ditambahkan.');
    }

    public function edit(Request $request, Classroom $class, Document $document): View
    {
        $document->load(['semester', 'course', 'classroom']);
        Gate::authorize('update', [$document, $class]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($class);

        $courses = $isAdmin
            ? $class->courses()
                ->where('semester_id', $document->semester_id)
                ->whereNull('archived_at')
                ->orderBy('name')
                ->get()
            : $this->manageableCoursesFor($class, $user)
                ->where('semester_id', $document->semester_id)
                ->values();

        return view('documents.edit', [
            'classroom' => $class,
            'document' => $document,
            'courses' => $courses,
            'categories' => DocumentCategory::cases(),
            'isAdmin' => $isAdmin,
        ]);
    }

    public function update(UpdateDocumentRequest $request, Classroom $class, Document $document, UpdateDocument $action): RedirectResponse
    {
        $action->execute(
            classroom: $class,
            document: $document,
            course: $request->course(),
            user: $request->user(),
            data: $request->safe()->except(['course_id', 'file']),
            file: $request->file('file'),
        );

        return redirect()
            ->route('classes.documents.index', [$class, 'semester' => $document->semester_id])
            ->with('status', 'Dokumen berhasil diperbarui.');
    }

    public function confirmArchive(Classroom $class, Document $document): View
    {
        $document->load(['semester', 'course', 'classroom']);
        Gate::authorize('delete', [$document, $class]);

        return view('documents.archive', [
            'classroom' => $class,
            'document' => $document,
        ]);
    }

    public function archive(Request $request, Classroom $class, Document $document, ArchiveDocument $action): RedirectResponse
    {
        $document->load(['semester', 'course', 'classroom']);
        Gate::authorize('delete', [$document, $class]);

        $action->execute($class, $document, $request->user());

        return redirect()
            ->route('classes.documents.index', [$class, 'semester' => $document->semester_id])
            ->with('status', 'Dokumen berhasil diarsipkan.');
    }

    public function restore(Request $request, Classroom $class, int $documentId, RestoreDocument $action): RedirectResponse
    {
        $document = Document::withTrashed()
            ->where('class_id', $class->getKey())
            ->with(['semester', 'course', 'classroom'])
            ->findOrFail($documentId);

        Gate::authorize('restore', [$document, $class]);

        $action->execute($class, $document, $request->user());

        return redirect()
            ->route('classes.documents.index', [$class, 'semester' => $document->semester_id])
            ->with('status', 'Dokumen berhasil dipulihkan.');
    }

    public function download(Classroom $class, int $documentId): StreamedResponse
    {
        $document = Document::withTrashed()
            ->where('class_id', $class->getKey())
            ->findOrFail($documentId);

        Gate::authorize('download', [$document, $class]);

        if ($document->type !== AttachmentType::File) {
            abort(404);
        }

        return AttachmentStorage::downloadPrivateFile($document->path, $document->title);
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
