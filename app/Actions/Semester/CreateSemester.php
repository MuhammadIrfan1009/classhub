<?php

namespace App\Actions\Semester;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\SemesterStatus;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateSemester
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Classroom $classroom, User $user, array $data): Semester
    {
        return DB::transaction(function () use ($classroom, $user, $data): Semester {
            $semester = new Semester;
            $semester->fill($data);
            $semester->forceFill([
                'class_id' => $classroom->getKey(),
                'status' => SemesterStatus::Upcoming,
            ]);
            $semester->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: 'semester.created',
                entityType: 'semester',
                entityId: $semester->getKey(),
                changes: ['number' => $semester->number],
            );

            return $semester;
        });
    }
}
