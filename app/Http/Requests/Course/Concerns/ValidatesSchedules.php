<?php

namespace App\Http\Requests\Course\Concerns;

use App\Enums\DayOfWeek;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesSchedules
{
    /**
     * @return array<string, mixed>
     */
    protected function scheduleRules(bool $allowId = false): array
    {
        $rules = [
            'schedules' => ['nullable', 'array', 'max:14'],
            'schedules.*.day_of_week' => ['required', 'integer', Rule::enum(DayOfWeek::class)],
            'schedules.*.starts_at' => ['required', 'date_format:H:i'],
            'schedules.*.ends_at' => ['required', 'date_format:H:i', 'after:schedules.*.starts_at'],
            'schedules.*.room' => ['nullable', 'string', 'max:255'],
        ];

        if ($allowId) {
            $rules['schedules.*.id'] = ['nullable', 'integer'];
        }

        return $rules;
    }

    protected function validateNoOverlappingSchedules(Validator $validator): void
    {
        $schedules = $this->input('schedules', []);
        if (! is_array($schedules)) {
            return;
        }

        $grouped = [];
        foreach ($schedules as $index => $item) {
            if (! is_array($item) || ! isset($item['day_of_week'], $item['starts_at'], $item['ends_at'])) {
                continue;
            }

            $grouped[(int) $item['day_of_week']][] = [
                'index' => $index,
                'starts_at' => (string) $item['starts_at'],
                'ends_at' => (string) $item['ends_at'],
            ];
        }

        foreach ($grouped as $daySchedules) {
            $count = count($daySchedules);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $daySchedules[$i];
                    $b = $daySchedules[$j];

                    if ($a['starts_at'] < $b['ends_at'] && $b['starts_at'] < $a['ends_at']) {
                        $validator->errors()->add(
                            "schedules.{$b['index']}.starts_at",
                            'Jadwal tidak boleh bertumpuk di hari yang sama.'
                        );
                    }
                }
            }
        }
    }
}
