<?php

namespace App\Http\Requests\Announcement;

use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Http\Requests\Task\Concerns\ValidatesTaskAttachments;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Course;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAnnouncementRequest extends FormRequest
{
    use ValidatesTaskAttachments;

    private ?Course $resolvedCourse = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        $announcement = $this->route('announcement');

        if (! $classroom instanceof Classroom || ! $announcement instanceof Announcement) {
            return false;
        }

        if (! ($this->user()?->can('update', [$announcement, $classroom]) ?? false)) {
            return false;
        }

        $courseId = $this->input('course_id');
        if ($courseId !== null && $courseId !== '') {
            $course = Course::query()->find($courseId);
            if ($course === null || $course->class_id !== $classroom->getKey()) {
                abort(404);
            }
            $this->resolvedCourse = $course;
        }

        if (! $this->user()->isAdminOf($classroom)) {
            $category = AnnouncementCategory::tryFrom((string) $this->input('category'));
            $priority = AnnouncementPriority::tryFrom((string) $this->input('priority', 'normal'));

            if ($this->resolvedCourse === null || ! $this->user()->canManageCourse($this->resolvedCourse)) {
                return false;
            }

            if ($category !== null && ! $category->allowedForPj()) {
                return false;
            }

            if ($priority === AnnouncementPriority::Emergency || $this->boolean('is_pinned')) {
                return false;
            }
        }

        $removeIds = $this->input('remove_attachment_ids', []);
        if (is_array($removeIds) && $removeIds !== []) {
            $existingIds = $announcement->attachments()->pluck('id')->all();
            foreach ($removeIds as $id) {
                if (! in_array((int) $id, $existingIds, true)) {
                    abort(404);
                }
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'course_id' => ['nullable', 'integer'],
            'category' => ['required', Rule::enum(AnnouncementCategory::class)],
            'priority' => ['required', Rule::enum(AnnouncementPriority::class)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'publish_mode' => ['required', Rule::in(['draft', 'publish', 'schedule'])],
            'publish_at' => ['required_if:publish_mode,schedule', 'nullable', 'date'],
            'important_date' => ['nullable', 'date'],
            'is_pinned' => ['sometimes', 'boolean'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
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
            /** @var Announcement $announcement */
            $announcement = $this->route('announcement');
            $category = AnnouncementCategory::tryFrom((string) $this->input('category'));

            if ($category === AnnouncementCategory::General && $this->resolvedCourse !== null) {
                $validator->errors()->add('course_id', 'Pengumuman kategori umum tidak boleh dikaitkan dengan mata kuliah.');
            }

            if ($category === AnnouncementCategory::Course && $this->resolvedCourse === null) {
                $validator->errors()->add('course_id', 'Pengumuman kategori mata kuliah wajib memilih mata kuliah.');
            }

            if ($this->resolvedCourse !== null && $this->resolvedCourse->semester_id !== $announcement->semester_id) {
                $validator->errors()->add('course_id', 'Mata kuliah harus berasal dari semester yang sama dengan pengumuman.');
            }

            if ($announcement->isVisibleToMembers() && $this->input('publish_mode') !== 'publish') {
                $validator->errors()->add('publish_mode', 'Pengumuman yang sudah terlihat tidak dapat dikembalikan menjadi draf atau terjadwal.');
            }

            if (! $announcement->isVisibleToMembers() && $this->input('publish_mode') === 'schedule' && $this->input('publish_at')) {
                $publishAt = CarbonImmutable::parse((string) $this->input('publish_at'), config('classhub.timezone'))->utc();
                if ($publishAt->lte(now())) {
                    $validator->errors()->add('publish_at', 'Waktu publikasi terjadwal harus di masa depan.');
                }
            }

            $existingCount = $announcement->attachments()->count();
            $removeCount = count(array_unique(array_map('intval', $this->input('remove_attachment_ids', []))));
            $newCount = count($this->input('attachments', []));

            if (($existingCount - $removeCount + $newCount) > 5) {
                $validator->errors()->add('attachments', 'Total lampiran maksimal 5 per pengumuman.');
            }
        });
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
