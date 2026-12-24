<?php

namespace App\Actions\Document;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AttachmentType;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Document;
use App\Models\User;
use App\Support\AttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdateDocument
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        Classroom $classroom,
        Document $document,
        ?Course $course,
        User $user,
        array $data,
        ?UploadedFile $file = null,
    ): Document {
        $oldPath = $document->path;
        $oldSize = $document->type === AttachmentType::File ? (int) $document->size : 0;

        $type = $data['type'] instanceof AttachmentType
            ? $data['type']
            : AttachmentType::from((string) $data['type']);

        $stored = null;
        if ($type === AttachmentType::File && $file !== null) {
            $stored = AttachmentStorage::storeUploadedFile($file, 'documents/files', $data['title'] ?? null);
        }

        try {
            return DB::transaction(function () use ($classroom, $document, $course, $user, $data, $type, $stored, $oldPath, $oldSize): Document {
                $newSize = match (true) {
                    $type === AttachmentType::Link => 0,
                    $stored !== null => $stored['size'],
                    default => $oldSize,
                };

                $deltaBytes = $newSize - $oldSize;
                AttachmentStorage::ensureWithinQuota($classroom, $deltaBytes, 'file');

                $document->fill([
                    'category' => $data['category'],
                    'title' => $data['title'],
                    'type' => $type,
                    'url' => $type === AttachmentType::Link ? $data['url'] : null,
                ]);
                $document->forceFill([
                    'course_id' => $course?->getKey(),
                ]);

                $pathToDelete = null;
                if ($type === AttachmentType::Link) {
                    $document->forceFill([
                        'path' => null,
                        'mime' => null,
                        'size' => null,
                    ]);
                    $pathToDelete = $oldPath;
                } elseif ($stored !== null) {
                    $document->forceFill([
                        'path' => $stored['path'],
                        'mime' => $stored['mime'],
                        'size' => $stored['size'],
                    ]);
                    $pathToDelete = $oldPath;
                }

                $document->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'document.updated',
                    entityType: 'document',
                    entityId: $document->getKey(),
                    courseId: $course?->getKey(),
                    changes: ['title' => $document->title],
                );

                if ($pathToDelete !== null) {
                    DB::afterCommit(function () use ($pathToDelete): void {
                        Storage::disk('local')->delete($pathToDelete);
                    });
                }

                return $document;
            });
        } catch (Throwable $exception) {
            if ($stored !== null) {
                Storage::disk('local')->delete($stored['path']);
            }

            throw $exception;
        }
    }
}
