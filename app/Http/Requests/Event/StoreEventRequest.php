<?php

namespace App\Http\Requests\Event;

use App\Enums\EventType;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Event;
use App\Models\Semester;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEventRequest extends FormRequest
{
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
            Event::class,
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
            'type' => ['required', Rule::enum(EventType::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'show_countdown' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'course_id' => $this->input('course_id') === '' ? null : $this->input('course_id'),
            'ends_at' => $this->input('ends_at') === '' ? null : $this->input('ends_at'),
            'show_countdown' => $this->boolean('show_countdown'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->resolvedSemester !== null && $this->resolvedCourse !== null
                && $this->resolvedCourse->semester_id !== $this->resolvedSemester->getKey()) {
                $validator->errors()->add('course_id', 'Mata kuliah harus berasal dari semester yang sama dengan acara.');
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

    public function startsAtUtc(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->validated('starts_at'), config('classhub.timezone'))->utc();
    }

    public function endsAtUtc(): ?CarbonImmutable
    {
        $endsAt = $this->validated('ends_at');

        return $endsAt !== null
            ? CarbonImmutable::parse((string) $endsAt, config('classhub.timezone'))->utc()
            : null;
    }
}
