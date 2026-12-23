<?php

namespace App\Actions\Classroom;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\ClassStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreateClassroom
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data, ?UploadedFile $photo = null): Classroom
    {
        $photoPath = null;

        if ($photo !== null) {
            $photoPath = Storage::disk('local')->putFile('classes/photos', $photo);
        }

        try {
            return DB::transaction(function () use ($user, $data, $photoPath): Classroom {
                $classroom = new Classroom;
                $classroom->fill($data);
                $classroom->forceFill([
                    'status' => ClassStatus::Active,
                    'photo_path' => $photoPath,
                    'created_by' => $user->getKey(),
                ]);
                $classroom->save();

                $membership = new ClassMember;
                $membership->forceFill([
                    'class_id' => $classroom->getKey(),
                    'user_id' => $user->getKey(),
                    'role' => MemberRole::Admin,
                    'status' => MemberStatus::Active,
                    'joined_at' => now(),
                ]);
                $membership->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'class.created',
                    entityType: 'classroom',
                    entityId: $classroom->getKey(),
                    changes: ['name' => $classroom->name],
                );

                return $classroom;
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }
    }
}
