<?php

namespace App\Queries;

use App\Enums\TaskStatus;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Event;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CalendarQuery
{
    public const VALID_TYPES = ['schedule', 'task', 'event', 'announcement'];

    /**
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function forRange(
        Classroom $classroom,
        Semester $semester,
        CarbonImmutable $rangeStartWib,
        CarbonImmutable $rangeEndWib,
        ?int $courseId = null,
        ?string $typeFilter = null,
    ): Collection {
        $timezone = (string) config('classhub.timezone', 'Asia/Jakarta');
        $rangeStart = $rangeStartWib->timezone($timezone)->startOfDay();
        $rangeEnd = $rangeEndWib->timezone($timezone)->endOfDay();

        $rangeStartUtc = $rangeStart->utc();
        $rangeEndUtc = $rangeEnd->utc();

        $items = collect();

        if ($typeFilter === null || $typeFilter === 'schedule') {
            $items = $items->merge(
                $this->scheduleItems($classroom, $semester, $rangeStart, $rangeEnd, $courseId)
            );
        }

        if ($typeFilter === null || $typeFilter === 'task') {
            $items = $items->merge(
                $this->taskItems($classroom, $semester, $rangeStartUtc, $rangeEndUtc, $courseId, $timezone)
            );
        }

        if ($typeFilter === null || $typeFilter === 'event') {
            $items = $items->merge(
                $this->eventItems($classroom, $semester, $rangeStart, $rangeEnd, $rangeStartUtc, $rangeEndUtc, $courseId, $timezone)
            );
        }

        if ($typeFilter === null || $typeFilter === 'announcement') {
            $items = $items->merge(
                $this->announcementItems($classroom, $semester, $rangeStart, $rangeEnd, $courseId)
            );
        }

        return $items
            ->groupBy('date')
            ->map(function (Collection $dayItems): Collection {
                return $dayItems->sort(function (array $a, array $b): int {
                    if ($a['has_time'] !== $b['has_time']) {
                        return $a['has_time'] ? 1 : -1;
                    }

                    $timeCmp = strcmp($a['sort_time'], $b['sort_time']);
                    if ($timeCmp !== 0) {
                        return $timeCmp;
                    }

                    return strcmp($a['title'], $b['title']);
                })->values();
            })
            ->sortKeys();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function scheduleItems(
        Classroom $classroom,
        Semester $semester,
        CarbonImmutable $rangeStart,
        CarbonImmutable $rangeEnd,
        ?int $courseId,
    ): Collection {
        $semesterStart = $semester->starts_on->toImmutable()->startOfDay();
        $semesterEnd = $semester->ends_on->toImmutable()->startOfDay();

        $effectiveStart = $rangeStart->startOfDay()->greaterThan($semesterStart)
            ? $rangeStart->startOfDay()
            : $semesterStart;
        $effectiveEnd = $rangeEnd->startOfDay()->lessThan($semesterEnd)
            ? $rangeEnd->startOfDay()
            : $semesterEnd;

        if ($effectiveStart->greaterThan($effectiveEnd)) {
            return collect();
        }

        $schedules = Schedule::query()
            ->where('class_id', $classroom->getKey())
            ->when($courseId !== null, fn ($q) => $q->where('course_id', $courseId))
            ->whereHas('course', fn ($q) => $q->where('semester_id', $semester->getKey())->whereNull('archived_at'))
            ->with('course')
            ->orderBy('starts_at')
            ->get();

        if ($schedules->isEmpty()) {
            return collect();
        }

        $byWeekday = $schedules->groupBy(fn (Schedule $schedule): int => $schedule->day_of_week->value);

        $results = collect();
        for ($day = $effectiveStart; $day->lessThanOrEqualTo($effectiveEnd); $day = $day->addDay()) {
            $daySchedules = $byWeekday->get($day->isoWeekday(), collect());
            foreach ($daySchedules as $schedule) {
                $course = $schedule->course;
                $dateStr = $day->toDateString();
                $startFormatted = $schedule->startsAtFormatted();
                $endFormatted = $schedule->endsAtFormatted();

                $results->push([
                    'id' => "schedule-{$schedule->getKey()}-{$dateStr}",
                    'kind' => 'schedule',
                    'kind_label' => 'Jadwal Kuliah',
                    'title' => $course->name,
                    'subtitle' => $schedule->room ? "Ruang {$schedule->room}" : $course->code,
                    'course_name' => $course->name,
                    'date' => $dateStr,
                    'has_time' => true,
                    'time_label' => "{$startFormatted} - {$endFormatted} WIB",
                    'sort_time' => "{$startFormatted}:00",
                    'url' => route('classes.courses.show', [$classroom, $course]),
                    'badge_classes' => $course->color->badgeClasses(),
                    'dot_class' => $course->color->dotClass(),
                ]);
            }
        }

        return $results;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function taskItems(
        Classroom $classroom,
        Semester $semester,
        CarbonImmutable $rangeStartUtc,
        CarbonImmutable $rangeEndUtc,
        ?int $courseId,
        string $timezone,
    ): Collection {
        $tasks = Task::query()
            ->where('class_id', $classroom->getKey())
            ->where('status', TaskStatus::Published->value)
            ->whereBetween('deadline_at', [$rangeStartUtc, $rangeEndUtc])
            ->when($courseId !== null, fn ($q) => $q->where('course_id', $courseId))
            ->whereHas('course', fn ($q) => $q->where('semester_id', $semester->getKey())->whereNull('archived_at'))
            ->with('course')
            ->orderBy('deadline_at')
            ->get();

        return $tasks->map(function (Task $task) use ($classroom, $timezone): array {
            $deadlineWib = $task->deadline_at->timezone($timezone);
            $course = $task->course;

            return [
                'id' => "task-{$task->getKey()}",
                'kind' => 'task',
                'kind_label' => 'Tugas',
                'title' => $task->title,
                'subtitle' => $course->name,
                'course_name' => $course->name,
                'date' => $deadlineWib->toDateString(),
                'has_time' => true,
                'time_label' => 'Tenggat '.$deadlineWib->format('H:i').' WIB',
                'sort_time' => $deadlineWib->format('H:i:s'),
                'url' => route('classes.tasks.show', [$classroom, $task]),
                'badge_classes' => $course->color->badgeClasses(),
                'dot_class' => $course->color->dotClass(),
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function eventItems(
        Classroom $classroom,
        Semester $semester,
        CarbonImmutable $rangeStart,
        CarbonImmutable $rangeEnd,
        CarbonImmutable $rangeStartUtc,
        CarbonImmutable $rangeEndUtc,
        ?int $courseId,
        string $timezone,
    ): Collection {
        $events = Event::query()
            ->where('class_id', $classroom->getKey())
            ->where('semester_id', $semester->getKey())
            ->when($courseId !== null, fn ($q) => $q->where('course_id', $courseId))
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereHas('course', fn ($cq) => $cq->whereNull('archived_at')))
            ->where('starts_at', '<=', $rangeEndUtc)
            ->where(function ($q) use ($rangeStartUtc): void {
                $q->where(function ($withEnd) use ($rangeStartUtc): void {
                    $withEnd->whereNotNull('ends_at')
                        ->where('ends_at', '>=', $rangeStartUtc);
                })->orWhere(function ($withoutEnd) use ($rangeStartUtc): void {
                    $withoutEnd->whereNull('ends_at')
                        ->where('starts_at', '>=', $rangeStartUtc);
                });
            })
            ->with('course')
            ->orderBy('starts_at')
            ->get();

        $results = collect();
        $rangeStartDay = $rangeStart->startOfDay();
        $rangeEndDay = $rangeEnd->startOfDay();

        foreach ($events as $event) {
            $startsWib = $event->starts_at->timezone($timezone);
            $endsWib = ($event->ends_at ?? $event->starts_at)->timezone($timezone);

            $loopStart = $startsWib->startOfDay()->greaterThan($rangeStartDay)
                ? $startsWib->startOfDay()
                : $rangeStartDay;
            $loopEnd = $endsWib->startOfDay()->lessThan($rangeEndDay)
                ? $endsWib->startOfDay()
                : $rangeEndDay;

            $course = $event->course;
            $badgeClasses = $this->courseOrNeutralBadge($course);
            $dotClass = $this->courseOrNeutralDot($course);

            for ($day = $loopStart; $day->lessThanOrEqualTo($loopEnd); $day = $day->addDay()) {
                $dateStr = $day->toDateString();

                if ($day->isSameDay($startsWib)) {
                    $sortTime = $startsWib->format('H:i:s');
                    $timeLabel = $event->ends_at !== null && $endsWib->isSameDay($startsWib)
                        ? $startsWib->format('H:i').' - '.$endsWib->format('H:i').' WIB'
                        : $startsWib->format('H:i').' WIB';
                } elseif ($event->ends_at !== null && $day->isSameDay($endsWib)) {
                    $sortTime = '00:00:00';
                    $timeLabel = 'Selesai '.$endsWib->format('H:i').' WIB';
                } else {
                    $sortTime = '00:00:00';
                    $timeLabel = 'Berlangsung';
                }

                $subtitleParts = array_filter([
                    $event->type->label(),
                    $course?->name,
                    $event->location,
                ]);

                $results->push([
                    'id' => "event-{$event->getKey()}-{$dateStr}",
                    'kind' => 'event',
                    'kind_label' => 'Acara',
                    'title' => $event->title,
                    'subtitle' => implode(' · ', $subtitleParts),
                    'course_name' => $course?->name,
                    'date' => $dateStr,
                    'has_time' => true,
                    'time_label' => $timeLabel,
                    'sort_time' => $sortTime,
                    'url' => route('classes.events.show', [$classroom, $event->getKey()]),
                    'badge_classes' => $badgeClasses,
                    'dot_class' => $dotClass,
                ]);
            }
        }

        return $results;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function announcementItems(
        Classroom $classroom,
        Semester $semester,
        CarbonImmutable $rangeStart,
        CarbonImmutable $rangeEnd,
        ?int $courseId,
    ): Collection {
        $announcements = Announcement::query()
            ->where('class_id', $classroom->getKey())
            ->where('semester_id', $semester->getKey())
            ->visibleToMembers()
            ->whereNotNull('important_date')
            ->whereBetween('important_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->when($courseId !== null, fn ($q) => $q->where('course_id', $courseId))
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereHas('course', fn ($cq) => $cq->whereNull('archived_at')))
            ->with('course')
            ->orderBy('important_date')
            ->get();

        return $announcements->map(function (Announcement $announcement) use ($classroom): array {
            $course = $announcement->course;
            $subtitleParts = array_filter([
                $announcement->category->label(),
                $course?->name,
            ]);

            return [
                'id' => "announcement-{$announcement->getKey()}",
                'kind' => 'announcement',
                'kind_label' => 'Pengumuman',
                'title' => $announcement->title,
                'subtitle' => implode(' · ', $subtitleParts),
                'course_name' => $course?->name,
                'date' => $announcement->important_date->toDateString(),
                'has_time' => false,
                'time_label' => null,
                'sort_time' => '00:00:00',
                'url' => route('classes.announcements.show', [$classroom, $announcement]),
                'badge_classes' => $this->courseOrNeutralBadge($course),
                'dot_class' => $this->courseOrNeutralDot($course),
            ];
        });
    }

    private function courseOrNeutralBadge(?Course $course): string
    {
        return $course !== null
            ? $course->color->badgeClasses()
            : 'border-slate-300 bg-slate-100 text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
    }

    private function courseOrNeutralDot(?Course $course): string
    {
        return $course !== null
            ? $course->color->dotClass()
            : 'bg-slate-500 dark:bg-slate-400';
    }
}
