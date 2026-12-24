<?php

namespace App\Actions\Reminder;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\ReminderSubject;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\ReminderRule;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use Illuminate\Support\Facades\DB;

class UpdateReminderRules
{
    public function __construct(
        private RecordActivityLog $recordActivityLog,
        private ReminderEngine $reminderEngine,
    ) {}

    /**
     * @param  array<int, int>  $enabledOffsets
     */
    public function execute(
        Classroom $classroom,
        ?Course $course,
        ReminderSubject $subject,
        array $enabledOffsets,
        User $user,
    ): void {
        $allOffsets = array_map('intval', (array) config('classhub.default_reminder_offsets', [4320, 1440, 180]));
        $enabledSet = array_map('intval', $enabledOffsets);

        DB::transaction(function () use ($classroom, $course, $subject, $allOffsets, $enabledSet, $user): void {
            foreach ($allOffsets as $offset) {
                $existing = ReminderRule::query()
                    ->where('class_id', $classroom->getKey())
                    ->when(
                        $course !== null,
                        fn ($q) => $q->where('course_id', $course->getKey()),
                        fn ($q) => $q->whereNull('course_id'),
                    )
                    ->where('subject', $subject->value)
                    ->where('offset_minutes', $offset)
                    ->first();

                $isEnabled = in_array($offset, $enabledSet, true);

                if ($existing !== null) {
                    $existing->forceFill(['is_enabled' => $isEnabled])->save();
                } else {
                    $rule = new ReminderRule;
                    $rule->fill([
                        'subject' => $subject,
                        'offset_minutes' => $offset,
                        'is_enabled' => $isEnabled,
                    ]);
                    $rule->forceFill([
                        'class_id' => $classroom->getKey(),
                        'course_id' => $course?->getKey(),
                    ]);
                    $rule->save();
                }
            }

            $this->reminderEngine->cancelPendingRemindersForRuleChange($classroom, $subject, $course?->getKey());

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'reminder_rule.updated',
                entityType: 'reminder_rule',
                entityId: $course?->getKey() ?? $classroom->getKey(),
                courseId: $course?->getKey(),
                changes: [
                    'subject' => $subject->value,
                    'enabled_offsets' => array_values($enabledSet),
                ],
            );
        });
    }
}
