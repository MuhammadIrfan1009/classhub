<?php

namespace App\Http\Requests\Task;

use App\Http\Requests\Task\Concerns\ValidatesTaskAttachments;
use App\Models\Classroom;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTaskRequest extends FormRequest
{
    use ValidatesTaskAttachments;

    public function authorize(): bool
    {
        $classroom = $this->route('class');
        $task = $this->route('task');

        if (! $classroom instanceof Classroom || ! $task instanceof Task) {
            return false;
        }

        if (! ($this->user()?->can('update', [$task, $classroom]) ?? false)) {
            return false;
        }

        $removeIds = $this->input('remove_attachment_ids', []);
        if (is_array($removeIds) && $removeIds !== []) {
            $existingIds = $task->attachments()->pluck('id')->all();
            foreach ($removeIds as $id) {
                if (! in_array((int) $id, $existingIds, true)) {
                    abort(404);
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
        return array_merge([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
            'assigned_on' => ['required', 'date'],
            'deadline_at' => ['required', 'date'],
            'submission_url' => array_merge(['nullable'], $this->httpUrlRules()),
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ], $this->attachmentRules(5));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Task $task */
            $task = $this->route('task');
            $existingCount = $task->attachments()->count();
            $removeCount = count(array_unique(array_map('intval', $this->input('remove_attachment_ids', []))));
            $newCount = count($this->input('attachments', []));

            if (($existingCount - $removeCount + $newCount) > 5) {
                $validator->errors()->add('attachments', 'Total lampiran maksimal 5 per tugas.');
            }
        });
    }

    public function deadlineAtUtc(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->validated('deadline_at'), config('classhub.timezone'))->utc();
    }
}
