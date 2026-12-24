<?php

namespace App\Http\Requests\Semester;

use App\Enums\SemesterTerm;
use App\Models\Classroom;
use App\Models\Semester;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('class');
        $semester = $this->route('semester');

        return $classroom instanceof Classroom
            && $semester instanceof Semester
            && ($this->user()?->can('update', [$semester, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Classroom $classroom */
        $classroom = $this->route('class');
        /** @var Semester $semester */
        $semester = $this->route('semester');

        return [
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:20',
                Rule::unique('semesters', 'number')
                    ->where('class_id', $classroom->getKey())
                    ->ignore($semester->getKey()),
            ],
            'academic_year' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! preg_match('/^(\d{4})\/(\d{4})$/', $value, $matches)) {
                        $fail('Format tahun akademik harus YYYY/YYYY, misalnya 2026/2027.');

                        return;
                    }

                    if ((int) $matches[2] !== (int) $matches[1] + 1) {
                        $fail('Tahun kedua pada tahun akademik harus tahun pertama ditambah 1.');
                    }
                },
            ],
            'term' => ['required', Rule::enum(SemesterTerm::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ];
    }
}
