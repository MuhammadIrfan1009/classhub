<?php

namespace App\Http\Requests\Document;

use App\Enums\AttachmentType;
use App\Enums\DocumentCategory;
use App\Http\Requests\Task\Concerns\ValidatesTaskAttachments;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Document;
use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDocumentRequest extends FormRequest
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

        return $this->user()->can('create', [
            Document::class,
            $classroom,
            $this->resolvedSemester,
            $this->resolvedCourse,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer'],
            'course_id' => ['nullable', 'integer'],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(AttachmentType::class)],
            'url' => array_merge(['required_if:type,link', 'nullable'], $this->httpUrlRules()),
            'file' => [
                'required_if:type,file',
                'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,png',
                'max:10240',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'course_id' => $this->input('course_id') === '' ? null : $this->input('course_id'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->resolvedSemester !== null && $this->resolvedCourse !== null
                && $this->resolvedCourse->semester_id !== $this->resolvedSemester->getKey()) {
                $validator->errors()->add('course_id', 'Mata kuliah harus berasal dari semester yang sama dengan dokumen.');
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
}
