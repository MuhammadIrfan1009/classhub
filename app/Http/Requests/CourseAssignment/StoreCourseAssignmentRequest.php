<?php

namespace App\Http\Requests\CourseAssignment;

use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseAssignmentRequest extends FormRequest
{
    private ?ClassMember $resolvedMember = null;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        $course = $this->route('course');

        if (! $classroom instanceof Classroom || ! $course instanceof Course) {
            return false;
        }

        if (! ($this->user()?->can('assign', [CourseAssignment::class, $course, $classroom]) ?? false)) {
            return false;
        }

        $memberId = $this->input('class_member_id');
        if ($memberId !== null && $memberId !== '') {
            $member = ClassMember::query()->find($memberId);
            if ($member === null || $member->class_id !== $classroom->getKey()) {
                abort(404);
            }

            $this->resolvedMember = $member;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_member_id' => ['required', 'integer'],
        ];
    }

    public function targetMember(): ClassMember
    {
        return $this->resolvedMember;
    }
}
