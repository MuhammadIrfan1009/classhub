<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Semester;
use App\Queries\CalendarQuery;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class CalendarController extends Controller
{
    public function index(Request $request, Classroom $class, CalendarQuery $calendarQuery): View
    {
        Gate::authorize('view', $class);

        $timezone = (string) config('classhub.timezone', 'Asia/Jakarta');
        $semesters = $class->semesters()->get();
        $activeSemester = $class->activeSemester()->first();

        $selectedSemester = $this->resolveSelectedSemester($request, $class, $semesters, $activeSemester);
        $selectedCourse = $this->resolveSelectedCourse($request, $class);

        $viewMode = (string) $request->query('tampilan', 'bulan');
        if (! in_array($viewMode, ['bulan', 'minggu', 'hari', 'daftar'], true)) {
            $viewMode = 'bulan';
        }

        $selectedType = (string) $request->query('jenis', '');
        if (! in_array($selectedType, CalendarQuery::VALID_TYPES, true)) {
            $selectedType = '';
        }

        $today = CarbonImmutable::now($timezone)->startOfDay();
        $anchorDate = $this->parseAnchorDate($request->query('tanggal'), $timezone, $today);

        [$rangeStart, $rangeEnd, $prevDate, $nextDate, $periodLabel] = $this->resolvePeriod(
            $viewMode,
            $anchorDate,
        );

        $courses = $selectedSemester !== null
            ? $selectedSemester->courses()->whereNull('archived_at')->orderBy('name')->get()
            : collect();

        $itemsByDate = $selectedSemester !== null
            ? $calendarQuery->forRange(
                classroom: $class,
                semester: $selectedSemester,
                rangeStartWib: $rangeStart,
                rangeEndWib: $rangeEnd,
                courseId: $selectedCourse?->getKey(),
                typeFilter: $selectedType !== '' ? $selectedType : null,
            )
            : collect();

        return view('calendar.index', [
            'classroom' => $class,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'courses' => $courses,
            'selectedCourse' => $selectedCourse,
            'selectedType' => $selectedType,
            'viewMode' => $viewMode,
            'anchorDate' => $anchorDate,
            'today' => $today,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'periodLabel' => $periodLabel,
            'itemsByDate' => $itemsByDate,
            'monthDays' => $viewMode === 'bulan' ? $this->buildDateRange($rangeStart, $rangeEnd) : collect(),
            'weekDays' => $viewMode === 'minggu' ? $this->buildDateRange($rangeStart, $rangeEnd) : collect(),
        ]);
    }

    /**
     * @param  Collection<int, Semester>  $semesters
     */
    private function resolveSelectedSemester(
        Request $request,
        Classroom $classroom,
        Collection $semesters,
        ?Semester $activeSemester,
    ): ?Semester {
        $rawSemester = $request->query('semester');
        if (is_string($rawSemester) && $rawSemester !== '' && ctype_digit($rawSemester) && (int) $rawSemester > 0) {
            $found = $semesters->firstWhere('id', (int) $rawSemester);
            if ($found === null) {
                abort(404);
            }

            return $found;
        }

        return $activeSemester;
    }

    private function resolveSelectedCourse(Request $request, Classroom $classroom): ?Course
    {
        $rawCourse = $request->query('mata_kuliah');
        if (is_string($rawCourse) && $rawCourse !== '' && ctype_digit($rawCourse) && (int) $rawCourse > 0) {
            $course = Course::query()->find((int) $rawCourse);
            if ($course === null || $course->class_id !== $classroom->getKey()) {
                abort(404);
            }

            return $course;
        }

        return null;
    }

    private function parseAnchorDate(mixed $rawDate, string $timezone, CarbonImmutable $fallback): CarbonImmutable
    {
        if (! is_string($rawDate) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            return $fallback;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $rawDate, $timezone);
        if ($parsed === false || $parsed->format('Y-m-d') !== $rawDate) {
            return $fallback;
        }

        return $parsed;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable, 3: CarbonImmutable, 4: string}
     */
    private function resolvePeriod(string $viewMode, CarbonImmutable $anchorDate): array
    {
        return match ($viewMode) {
            'minggu' => [
                $start = $anchorDate->startOfWeek(CarbonInterface::MONDAY),
                $end = $anchorDate->endOfWeek(CarbonInterface::SUNDAY),
                $anchorDate->subWeek(),
                $anchorDate->addWeek(),
                $start->translatedFormat('d M').' - '.$end->translatedFormat('d M Y'),
            ],
            'hari' => [
                $anchorDate->startOfDay(),
                $anchorDate->endOfDay(),
                $anchorDate->subDay(),
                $anchorDate->addDay(),
                $anchorDate->translatedFormat('l, d F Y'),
            ],
            'daftar' => [
                $anchorDate->startOfDay(),
                $end = $anchorDate->addDays(30)->endOfDay(),
                $anchorDate->subDays(30),
                $anchorDate->addDays(30),
                '30 Hari Mendatang ('.$anchorDate->translatedFormat('d M').' - '.$end->translatedFormat('d M Y').')',
            ],
            default => [
                $anchorDate->startOfMonth()->startOfWeek(CarbonInterface::MONDAY),
                $anchorDate->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY),
                $anchorDate->startOfMonth()->subMonth(),
                $anchorDate->startOfMonth()->addMonth(),
                $anchorDate->translatedFormat('F Y'),
            ],
        };
    }

    /**
     * @return Collection<int, CarbonImmutable>
     */
    private function buildDateRange(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $days = collect();
        for ($day = $start->startOfDay(); $day->lessThanOrEqualTo($end->startOfDay()); $day = $day->addDay()) {
            $days->push($day);
        }

        return $days;
    }
}
