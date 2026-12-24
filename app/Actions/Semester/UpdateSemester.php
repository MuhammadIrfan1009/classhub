<?php

namespace App\Actions\Semester;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateSemester
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Classroom $classroom, Semester $semester, User $user, array $data): Semester
    {
        return DB::transaction(function () use ($classroom, $semester, $user, $data): Semester {
            $original = $semester->getAttributes();
            $semester->fill($data);

            $changes = [];
            foreach ($semester->getDirty() as $field => $newValue) {
                $changes[$field] = [
                    'before' => $original[$field] ?? null,
                    'after' => $newValue,
                ];
            }

            if ($semester->isDirty()) {
                $semester->save();
            }

            if ($changes !== []) {
                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'semester.updated',
                    entityType: 'semester',
                    entityId: $semester->getKey(),
                    changes: $changes,
                );
            }

            return $semester;
        });
    }
}
