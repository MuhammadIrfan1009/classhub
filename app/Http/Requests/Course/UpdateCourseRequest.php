<?php

namespace App\Http\Requests\Course;

use App\Enums\CourseColor;
use App\Http\Requests\Course\Concerns\ValidatesSchedules;
use App\Models\Classroom;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCourseRequest extends FormRequest
{
    use ValidatesSchedules;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        $course = $this->route('course');

        if (! $classroom instanceof Classroom || ! $course instanceof Course) {
            return false;
        }

        if (! ($this->user()?->can('update', [$course, $classroom]) ?? false)) {
            return false;
        }

        $schedules = $this->input('schedules', []);
        if (is_array($schedules)) {
            $existingIds = $course->schedules()->pluck('id')->all();

            foreach ($schedules as $item) {
                if (is_array($item) && isset($item['id']) && $item['id'] !== '' && $item['id'] !== null) {
                    if (! in_array((int) $item['id'], $existingIds, true)) {
                        abort(404);
                    }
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
        /** @var Course $course */
        $course = $this->route('course');

        return array_merge([
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('courses', 'code')
                    ->where('semester_id', $course->semester_id)
                    ->ignore($course->getKey()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:12'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', Rule::enum(CourseColor::class)],
        ], $this->scheduleRules(allowId: true));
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
}
