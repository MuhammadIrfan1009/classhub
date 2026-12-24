<?php

namespace App\Http\Requests\Reminder;

use App\Enums\ReminderSubject;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\ReminderRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReminderRuleRequest extends FormRequest
{
    private ?Course $resolvedCourse = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        if (! $classroom instanceof Classroom || ! ($this->user()?->isActiveMemberOf($classroom) ?? false)) {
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

        return $this->user()->can('update', [ReminderRule::class, $classroom, $this->resolvedCourse]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['nullable', 'integer'],
            'subject' => ['required', Rule::enum(ReminderSubject::class)],
            'enabled_offsets' => ['nullable', 'array'],
            'enabled_offsets.*' => ['integer', Rule::in((array) config('classhub.default_reminder_offsets', [4320, 1440, 180]))],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'course_id' => $this->input('course_id') === '' ? null : $this->input('course_id'),
        ]);
    }

    public function course(): ?Course
    {
        return $this->resolvedCourse;
    }
}
