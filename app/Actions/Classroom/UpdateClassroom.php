<?php

namespace App\Actions\Classroom;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdateClassroom
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        Classroom $classroom,
        User $user,
        array $data,
        ?UploadedFile $photo = null,
        bool $removePhoto = false,
    ): Classroom {
        $oldPhotoPath = $classroom->photo_path;
        $newPhotoPath = null;

        if ($photo !== null) {
            $newPhotoPath = Storage::disk('local')->putFile('classes/photos', $photo);
        }

        try {
            return DB::transaction(function () use ($classroom, $user, $data, $oldPhotoPath, $newPhotoPath, $removePhoto): Classroom {
                $original = $classroom->getAttributes();
                $classroom->fill($data);

                $changes = [];
                foreach ($classroom->getDirty() as $field => $newValue) {
                    $changes[$field] = [
                        'before' => $original[$field] ?? null,
                        'after' => $newValue,
                    ];
                }

                if ($newPhotoPath !== null) {
                    $classroom->forceFill(['photo_path' => $newPhotoPath]);
                    $changes['photo'] = ['updated' => true];
                } elseif ($removePhoto && $oldPhotoPath !== null) {
                    $classroom->forceFill(['photo_path' => null]);
                    $changes['photo'] = ['removed' => true];
                }

                if ($classroom->isDirty()) {
                    $classroom->save();
                }

                if ($changes !== []) {
                    $this->recordActivityLog->execute(
                        classroom: $classroom,
                        user: $user,
                        action: 'class.updated',
                        entityType: 'classroom',
                        entityId: $classroom->getKey(),
                        changes: $changes,
                    );
                }

                if ($oldPhotoPath !== null && ($newPhotoPath !== null || $removePhoto)) {
                    DB::afterCommit(function () use ($oldPhotoPath): void {
                        Storage::disk('local')->delete($oldPhotoPath);
                    });
                }

                return $classroom;
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('local')->delete($newPhotoPath);
            }

            throw $exception;
        }
    }
}
