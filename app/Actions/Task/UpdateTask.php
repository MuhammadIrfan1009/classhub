<?php

namespace App\Actions\Task;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AttachmentType;
use App\Models\Classroom;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskRevision;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use App\Support\AttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class UpdateTask
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $newAttachments
     * @param  array<int, int>  $removeAttachmentIds
     */
    public function execute(
        Classroom $classroom,
        Task $task,
        User $user,
        array $data,
        array $newAttachments = [],
        array $removeAttachmentIds = [],
    ): Task {
        $storedPaths = [];

        try {
            $preparedAttachments = [];
            foreach ($newAttachments as $item) {
                $type = AttachmentType::from((string) $item['type']);

                if ($type === AttachmentType::File) {
                    /** @var UploadedFile $file */
                    $file = $item['file'];
                    $stored = AttachmentStorage::storeUploadedFile($file, 'tasks/attachments', $item['title'] ?? null);
                    $storedPaths[] = $stored['path'];

                    $preparedAttachments[] = [
                        'type' => AttachmentType::File,
                        'title' => $stored['title'],
                        'path' => $stored['path'],
                        'url' => null,
                        'mime' => $stored['mime'],
                        'size' => $stored['size'],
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

            return DB::transaction(function () use ($classroom, $task, $user, $data, $preparedAttachments, $removeAttachmentIds): Task {
                $wasPublished = $task->isPublished();
                $oldDeadline = $task->deadline_at?->toImmutable();
                $beforeAttributes = [
                    'title' => $task->title,
                    'description' => $task->description,
                    'notes' => $task->notes,
                    'lecturer_name' => $task->lecturer_name,
                    'assigned_on' => $task->assigned_on?->format('Y-m-d'),
                    'deadline_at' => $task->deadline_at?->utc()->toIso8601String(),
                    'submission_url' => $task->submission_url,
                ];

                $task->fill($data);
                $task->forceFill(['updated_by' => $user->getKey()]);

                $changes = [];
                if ($task->isDirty()) {
                    $dirty = $task->getDirty();
                    $task->save();

                    $afterAttributes = [
                        'title' => $task->title,
                        'description' => $task->description,
                        'notes' => $task->notes,
                        'lecturer_name' => $task->lecturer_name,
                        'assigned_on' => $task->assigned_on?->format('Y-m-d'),
                        'deadline_at' => $task->deadline_at?->utc()->toIso8601String(),
                        'submission_url' => $task->submission_url,
                    ];

                    foreach (array_keys($dirty) as $field) {
                        if (array_key_exists($field, $beforeAttributes) && $beforeAttributes[$field] !== $afterAttributes[$field]) {
                            $changes[$field] = [
                                'before' => $beforeAttributes[$field],
                                'after' => $afterAttributes[$field],
                            ];
                        }
                    }
                }

                $pathsToDelete = [];
                $removedBytes = 0;
                if ($removeAttachmentIds !== []) {
                    $toRemove = TaskAttachment::query()
                        ->where('task_id', $task->getKey())
                        ->where('class_id', $classroom->getKey())
                        ->whereIn('id', $removeAttachmentIds)
                        ->get();

                    foreach ($toRemove as $attachment) {
                        if ($attachment->path !== null) {
                            $pathsToDelete[] = $attachment->path;
                            $removedBytes += (int) $attachment->size;
                        }
                        $attachment->delete();
                    }

                    if ($toRemove->isNotEmpty()) {
                        $changes['attachments_removed'] = $toRemove->count();
                    }
                }

                $addedBytes = (int) collect($preparedAttachments)->sum('size');
                AttachmentStorage::ensureWithinQuota($classroom, $addedBytes - $removedBytes);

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

                if ($preparedAttachments !== []) {
                    $changes['attachments_added'] = count($preparedAttachments);
                }

                if ($wasPublished && $changes !== []) {
                    $revision = new TaskRevision;
                    $revision->forceFill([
                        'class_id' => $classroom->getKey(),
                        'task_id' => $task->getKey(),
                        'user_id' => $user->getKey(),
                        'changes' => $changes,
                    ]);
                    $revision->save();
                }

                if ($changes !== []) {
                    $this->recordActivityLog->execute(
                        classroom: $classroom,
                        user: $user,
                        action: 'task.updated',
                        entityType: 'task',
                        entityId: $task->getKey(),
                        courseId: $task->course_id,
                        changes: ['title' => $task->title],
                    );
                }

                if ($pathsToDelete !== []) {
                    DB::afterCommit(function () use ($pathsToDelete): void {
                        Storage::disk('local')->delete($pathsToDelete);
                    });
                }

                if ($wasPublished && isset($changes['deadline_at']) && $oldDeadline !== null) {
                    DB::afterCommit(function () use ($task, $oldDeadline): void {
                        app(ReminderEngine::class)->triggerTaskDeadlineChanged($task, $oldDeadline);
                    });
                }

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
