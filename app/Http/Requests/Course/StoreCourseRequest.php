<?php

namespace App\Http\Requests\Course;

use App\Enums\CourseColor;
use App\Http\Requests\Course\Concerns\ValidatesSchedules;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCourseRequest extends FormRequest
{
    use ValidatesSchedules;

    private ?Semester $resolvedSemester = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        if (! $classroom instanceof Classroom || ! ($this->user()?->can('create', [Course::class, $classroom]) ?? false)) {
            return false;
        }

        $semesterId = $this->input('semester_id');
        if ($semesterId !== null && $semesterId !== '') {
            $semester = Semester::query()->find($semesterId);
            if ($semester === null || $semester->class_id !== $classroom->getKey()) {
                abort(404);
            }

            if ($semester->isArchived()) {
                return false;
            }

            $this->resolvedSemester = $semester;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $semesterId = $this->resolvedSemester?->getKey() ?? 0;

        return array_merge([
            'semester_id' => ['required', 'integer'],
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('courses', 'code')->where('semester_id', $semesterId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:12'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', Rule::enum(CourseColor::class)],
        ], $this->scheduleRules());
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code') && is_string($this->input('code'))) {
            $this->merge([
                'code' => Str::upper(trim($this->input('code'))),
            ]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateNoOverlappingSchedules($validator);
        });
    }

    public function semester(): Semester
    {
        return $this->resolvedSemester;
    }
}
