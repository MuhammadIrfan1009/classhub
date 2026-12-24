<?php

namespace App\Http\Requests\Announcement;

use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Http\Requests\Task\Concerns\ValidatesTaskAttachments;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Semester;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAnnouncementRequest extends FormRequest
{
    use ValidatesTaskAttachments;

    private ?Semester $resolvedSemester = null;

    private ?Course $resolvedCourse = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        if (! $classroom instanceof Classroom || ! ($this->user()?->isActiveMemberOf($classroom) ?? false)) {
            return false;
        }

        $semesterId = $this->input('semester_id');
        if ($semesterId !== null && $semesterId !== '') {
            $semester = Semester::query()->find($semesterId);
            if ($semester === null || $semester->class_id !== $classroom->getKey()) {
                abort(404);
            }
            $this->resolvedSemester = $semester;
        }

        $courseId = $this->input('course_id');
        if ($courseId !== null && $courseId !== '') {
            $course = Course::query()->find($courseId);
            if ($course === null || $course->class_id !== $classroom->getKey()) {
                abort(404);
            }
            $this->resolvedCourse = $course;
        }

        $category = AnnouncementCategory::tryFrom((string) $this->input('category'));
        $priority = AnnouncementPriority::tryFrom((string) $this->input('priority', 'normal'));
        $isPinned = $this->boolean('is_pinned');

        return $this->user()->can('create', [
            Announcement::class,
            $classroom,
            $this->resolvedSemester,
            $this->resolvedCourse,
            $category,
            $priority,
            $isPinned,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'semester_id' => ['required', 'integer'],
            'course_id' => ['nullable', 'integer'],
            'category' => ['required', Rule::enum(AnnouncementCategory::class)],
            'priority' => ['required', Rule::enum(AnnouncementPriority::class)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'publish_mode' => ['required', Rule::in(['draft', 'publish', 'schedule'])],
            'publish_at' => ['required_if:publish_mode,schedule', 'nullable', 'date'],
            'important_date' => ['nullable', 'date'],
            'is_pinned' => ['sometimes', 'boolean'],
        ], $this->attachmentRules(5));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_pinned' => $this->boolean('is_pinned'),
            'course_id' => $this->input('course_id') === '' ? null : $this->input('course_id'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $category = AnnouncementCategory::tryFrom((string) $this->input('category'));

            if ($category === AnnouncementCategory::General && $this->resolvedCourse !== null) {
                $validator->errors()->add('course_id', 'Pengumuman kategori umum tidak boleh dikaitkan dengan mata kuliah.');
            }

            if ($category === AnnouncementCategory::Course && $this->resolvedCourse === null) {
                $validator->errors()->add('course_id', 'Pengumuman kategori mata kuliah wajib memilih mata kuliah.');
            }

            if ($this->resolvedSemester !== null && $this->resolvedCourse !== null
                && $this->resolvedCourse->semester_id !== $this->resolvedSemester->getKey()) {
                $validator->errors()->add('course_id', 'Mata kuliah harus berasal dari semester yang sama dengan pengumuman.');
            }

            if ($this->input('publish_mode') === 'schedule' && $this->input('publish_at')) {
                $publishAt = CarbonImmutable::parse((string) $this->input('publish_at'), config('classhub.timezone'))->utc();
                if ($publishAt->lte(now())) {
                    $validator->errors()->add('publish_at', 'Waktu publikasi terjadwal harus di masa depan.');
                }
            }
        });
    }

    public function semester(): Semester
    {
        return $this->resolvedSemester;
    }

    public function course(): ?Course
    {
        return $this->resolvedCourse;
    }

    public function publishAtUtc(): ?CarbonImmutable
    {
        if ($this->input('publish_mode') !== 'schedule') {
            return null;
        }

        return CarbonImmutable::parse((string) $this->validated('publish_at'), config('classhub.timezone'))->utc();
    }
}
