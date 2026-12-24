<?php

namespace App\Actions\Document;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AttachmentType;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Document;
use App\Models\Semester;
use App\Models\User;
use App\Support\AttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreateDocument
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        Classroom $classroom,
        Semester $semester,
        ?Course $course,
        User $user,
        array $data,
        ?UploadedFile $file = null,
    ): Document {
        $stored = null;
        $type = $data['type'] instanceof AttachmentType
            ? $data['type']
            : AttachmentType::from((string) $data['type']);

        if ($type === AttachmentType::File && $file !== null) {
            $stored = AttachmentStorage::storeUploadedFile($file, 'documents/files', $data['title'] ?? null);
        }

        try {
            return DB::transaction(function () use ($classroom, $semester, $course, $user, $data, $type, $stored): Document {
                if ($stored !== null) {
                    AttachmentStorage::ensureWithinQuota($classroom, $stored['size'], 'file');
                }

                $document = new Document;
                $document->fill([
                    'category' => $data['category'],
                    'title' => $data['title'],
                    'type' => $type,
                    'url' => $type === AttachmentType::Link ? $data['url'] : null,
                ]);
                $document->forceFill([
                    'class_id' => $classroom->getKey(),
                    'semester_id' => $semester->getKey(),
                    'course_id' => $course?->getKey(),
                    'path' => $stored['path'] ?? null,
                    'mime' => $stored['mime'] ?? null,
                    'size' => $stored['size'] ?? null,
                    'uploaded_by' => $user->getKey(),
                ]);
                $document->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'document.created',
                    entityType: 'document',
                    entityId: $document->getKey(),
                    courseId: $course?->getKey(),
                    changes: ['title' => $document->title],
                );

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
