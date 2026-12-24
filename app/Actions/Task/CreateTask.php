<?php

namespace App\Actions\Task;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AttachmentType;
use App\Enums\TaskStatus;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CreateTask
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $attachments
     */
    public function execute(
        Classroom $classroom,
        Course $course,
        User $user,
        array $data,
        array $attachments = [],
        bool $publishNow = false,
    ): Task {
        $storedPaths = [];

        try {
            $preparedAttachments = [];
            foreach ($attachments as $item) {
                $type = AttachmentType::from((string) $item['type']);

                if ($type === AttachmentType::File) {
                    /** @var UploadedFile $file */
                    $file = $item['file'];
                    $path = Storage::disk('local')->putFile('tasks/attachments', $file);
                    $storedPaths[] = $path;

                    $sanitizedOriginal = $this->sanitizeFilename($file->getClientOriginalName());
                    $title = trim((string) ($item['title'] ?? '')) !== ''
                        ? trim((string) $item['title'])
                        : $sanitizedOriginal;

                    $preparedAttachments[] = [
                        'type' => AttachmentType::File,
                        'title' => $title,
                        'path' => $path,
                        'url' => null,
                        'mime' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ];
                } else {
                    $title = trim((string) ($item['title'] ?? '')) !== ''
                        ? trim((string) $item['title'])
                        : (string) $item['url'];

                    $preparedAttachments[] = [
                        'type' => AttachmentType::Link,
                        'title' => Str::limit($title, 255, ''),
                        'path' => null,
                        'url' => $item['url'],
                        'mime' => null,
                        'size' => null,
                    ];
                }
            }

            return DB::transaction(function () use ($classroom, $course, $user, $data, $preparedAttachments, $publishNow): Task {
                $task = new Task;
                $task->fill($data);
                if (($data['lecturer_name'] ?? null) === null || trim((string) $data['lecturer_name']) === '') {
                    $task->lecturer_name = $course->lecturer_name;
                }

                $task->forceFill([
                    'class_id' => $classroom->getKey(),
                    'course_id' => $course->getKey(),
                    'status' => $publishNow ? TaskStatus::Published : TaskStatus::Draft,
                    'published_at' => $publishNow ? now() : null,
                    'created_by' => $user->getKey(),
                    'updated_by' => $user->getKey(),
                ]);
                $task->save();

                foreach ($preparedAttachments as $attachmentData) {
                    $attachment = new TaskAttachment;
                    $attachment->forceFill([
                        'class_id' => $classroom->getKey(),
                        'task_id' => $task->getKey(),
                        'type' => $attachmentData['type'],
                        'title' => $attachmentData['title'],
                        'path' => $attachmentData['path'],
                        'url' => $attachmentData['url'],
                        'mime' => $attachmentData['mime'],
                        'size' => $attachmentData['size'],
                    ]);
                    $attachment->save();
                }

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: $publishNow ? 'task.published' : 'task.created',
                    entityType: 'task',
                    entityId: $task->getKey(),
                    courseId: $course->getKey(),
                    changes: ['title' => $task->title],
                );

                return $task;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    private function sanitizeFilename(string $filename): string
    {
        $base = basename($filename);
        $cleaned = preg_replace('/[^\w\s.\-]/u', '_', $base) ?: 'lampiran';

        return Str::limit(trim($cleaned), 255, '');
    }
}
