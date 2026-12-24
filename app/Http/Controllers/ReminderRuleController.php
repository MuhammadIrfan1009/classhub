<?php

namespace App\Http\Controllers;

use App\Actions\Reminder\UpdateReminderRules;
use App\Enums\ReminderSubject;
use App\Http\Requests\Reminder\UpdateReminderRuleRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\ReminderRule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ReminderRuleController extends Controller
{
    public function index(Request $request, Classroom $class): View
    {
        Gate::authorize('viewAny', [ReminderRule::class, $class]);

        $user = $request->user();
        $isAdmin = $user->isAdminOf($class);
        $defaultOffsets = array_map('intval', (array) config('classhub.default_reminder_offsets', [4320, 1440, 180]));

        $selectedCourse = null;
        $rawCourse = $request->query('mata_kuliah');
        if (is_string($rawCourse) && $rawCourse !== '' && ctype_digit($rawCourse) && (int) $rawCourse > 0) {
            $selectedCourse = Course::query()
                ->where('class_id', $class->getKey())
                ->findOrFail((int) $rawCourse);
        }

        $courses = $class->courses()
            ->whereNull('archived_at')
            ->with(['semester', 'classroom'])
            ->orderBy('name')
            ->get()
            ->filter(fn (Course $course): bool => $isAdmin || $user->canManageCourse($course))
            ->values();

        if (! $isAdmin && $selectedCourse === null) {
            $selectedCourse = $courses->first();
        }

        if (! $isAdmin && $selectedCourse !== null && ! $user->canManageCourse($selectedCourse)) {
            abort(403);
        }

        $rules = ReminderRule::query()
            ->where('class_id', $class->getKey())
            ->when(
                $selectedCourse !== null,
                fn ($q) => $q->where('course_id', $selectedCourse->getKey()),
                fn ($q) => $q->whereNull('course_id'),
            )
            ->get();

        $taskEnabledOffsets = $this->resolveCheckedOffsets($rules, ReminderSubject::Task, $defaultOffsets);
        $eventEnabledOffsets = $this->resolveCheckedOffsets($rules, ReminderSubject::Event, $defaultOffsets);

        return view('reminders.index', [
            'classroom' => $class,
            'isAdmin' => $isAdmin,
            'courses' => $courses,
            'selectedCourse' => $selectedCourse,
            'defaultOffsets' => $defaultOffsets,
            'taskEnabledOffsets' => $taskEnabledOffsets,
            'eventEnabledOffsets' => $eventEnabledOffsets,
        ]);
    }

    public function update(UpdateReminderRuleRequest $request, Classroom $class, UpdateReminderRules $action): RedirectResponse
    {
        $validated = $request->validated();
        $subject = ReminderSubject::from((string) $validated['subject']);
        $enabledOffsets = array_map('intval', (array) ($validated['enabled_offsets'] ?? []));

        $action->execute(
            classroom: $class,
            course: $request->course(),
            subject: $subject,
            enabledOffsets: $enabledOffsets,
            user: $request->user(),
        );

        return redirect()
            ->route('classes.reminders.index', array_filter([
                $class,
                'mata_kuliah' => $request->course()?->getKey(),
            ]))
            ->with('status', 'Aturan pengingat berhasil diperbarui.');
    }

    /**
     * @param  Collection<int, ReminderRule>  $rules
     * @param  array<int, int>  $defaultOffsets
     * @return array<int, int>
     */
    private function resolveCheckedOffsets($rules, ReminderSubject $subject, array $defaultOffsets): array
    {
        $filtered = $rules->where('subject', $subject);
        if ($filtered->isEmpty()) {
            return $defaultOffsets;
        }

        return $filtered
            ->where('is_enabled', true)
            ->pluck('offset_minutes')
            ->map(fn ($v): int => (int) $v)
            ->values()
            ->all();
    }
}
