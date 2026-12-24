<?php

namespace App\Http\Requests\Task;

use App\Http\Requests\Task\Concerns\ValidatesTaskAttachments;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    use ValidatesTaskAttachments;

    private ?Course $resolvedCourse = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        if (! $classroom instanceof Classroom) {
            return false;
        }

        $courseId = $this->input('course_id');
        if ($courseId !== null && $courseId !== '') {
            $course = Course::query()->find($courseId);
            if ($course === null || $course->class_id !== $classroom->getKey()) {
                abort(404);
            }

            $this->resolvedCourse = $course;

            return $this->user()?->can('create', [Task::class, $course, $classroom]) ?? false;
        }

        return $this->user()?->isActiveMemberOf($classroom) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'course_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
            'assigned_on' => ['required', 'date'],
            'deadline_at' => ['required', 'date'],
            'submission_url' => array_merge(['nullable'], $this->httpUrlRules()),
            'publish_now' => ['sometimes', 'boolean'],
        ], $this->attachmentRules(5));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'publish_now' => $this->boolean('publish_now'),
        ]);
    }

    public function course(): Course
    {
        return $this->resolvedCourse;
    }

    public function deadlineAtUtc(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->validated('deadline_at'), config('classhub.timezone'))->utc();
    }
}
