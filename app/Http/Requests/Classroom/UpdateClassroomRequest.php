<?php

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('class');

        return $classroom instanceof Classroom
            && ($this->user()?->can('update', $classroom) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'study_program' => ['required', 'string', 'max:255'],
            'faculty' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'cohort_year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'requires_join_approval' => ['sometimes', 'boolean'],
            'pj_can_manage_reminders' => ['sometimes', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requires_join_approval' => $this->boolean('requires_join_approval'),
            'pj_can_manage_reminders' => $this->boolean('pj_can_manage_reminders'),
            'remove_photo' => $this->boolean('remove_photo'),
        ]);
    }
}
