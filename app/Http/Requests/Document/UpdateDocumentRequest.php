<?php

namespace App\Http\Requests\Document;

use App\Enums\AttachmentType;
use App\Enums\DocumentCategory;
use App\Http\Requests\Task\Concerns\ValidatesTaskAttachments;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateDocumentRequest extends FormRequest
{
    use ValidatesTaskAttachments;

    private ?Course $resolvedCourse = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        $document = $this->route('document');

        if (! $classroom instanceof Classroom || ! $document instanceof Document) {
            return false;
        }

        if (! ($this->user()?->can('update', [$document, $classroom]) ?? false)) {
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
            if ($this->resolvedCourse === null || ! $this->user()->canManageCourse($this->resolvedCourse)) {
                return false;
            }
        } elseif ($this->resolvedCourse !== null && $this->resolvedCourse->isArchived()) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['nullable', 'integer'],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(AttachmentType::class)],
            'url' => array_merge(['required_if:type,link', 'nullable'], $this->httpUrlRules()),
            'file' => [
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
            /** @var Document $document */
            $document = $this->route('document');

            if ($this->resolvedCourse !== null && $this->resolvedCourse->semester_id !== $document->semester_id) {
                $validator->errors()->add('course_id', 'Mata kuliah harus berasal dari semester yang sama dengan dokumen.');
            }

            if ($this->input('type') === AttachmentType::File->value
                && ! $this->hasFile('file')
                && $document->type !== AttachmentType::File) {
                $validator->errors()->add('file', 'Berkas wajib diunggah saat memilih tipe berkas.');
            }
        });
    }

    public function course(): ?Course
    {
        return $this->resolvedCourse;
    }
}
