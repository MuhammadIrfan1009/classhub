<?php

namespace App\Actions\Announcement;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AnnouncementStatus;
use App\Enums\AttachmentType;
use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Semester;
use App\Models\User;
use App\Services\Notification\ReminderEngine;
use App\Support\AttachmentStorage;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CreateAnnouncement
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $attachments
     */
    public function execute(
        Classroom $classroom,
        Semester $semester,
        ?Course $course,
        User $user,
        array $data,
        string $publishMode = 'draft',
        ?CarbonInterface $publishAt = null,
        bool $isPinned = false,
        array $attachments = [],
    ): Announcement {
        $storedPaths = [];

        try {
            $preparedAttachments = [];
            foreach ($attachments as $item) {
                $type = AttachmentType::from((string) $item['type']);

                if ($type === AttachmentType::File) {
                    /** @var UploadedFile $file */
                    $file = $item['file'];
                    $stored = AttachmentStorage::storeUploadedFile($file, 'announcements/attachments', $item['title'] ?? null);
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
                        ? trim((string) ($item['title']))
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

            return DB::transaction(function () use ($classroom, $semester, $course, $user, $data, $publishMode, $publishAt, $isPinned, $preparedAttachments): Announcement {
                $newBytes = (int) collect($preparedAttachments)->sum('size');
                AttachmentStorage::ensureWithinQuota($classroom, $newBytes);

                $status = match ($publishMode) {
                    'publish' => AnnouncementStatus::Published,
                    'schedule' => AnnouncementStatus::Scheduled,
                    default => AnnouncementStatus::Draft,
                };

                $announcement = new Announcement;
                $announcement->fill($data);
                $announcement->forceFill([
                    'class_id' => $classroom->getKey(),
                    'semester_id' => $semester->getKey(),
                    'course_id' => $course?->getKey(),
                    'status' => $status,
                    'publish_at' => $status === AnnouncementStatus::Scheduled ? $publishAt : null,
                    'published_at' => $status === AnnouncementStatus::Published ? now() : null,
                    'is_pinned' => $isPinned,
                    'created_by' => $user->getKey(),
                ]);
                $announcement->save();

                foreach ($preparedAttachments as $attachmentData) {
                    $attachment = new AnnouncementAttachment;
                    $attachment->forceFill([
                        'class_id' => $classroom->getKey(),
                        'announcement_id' => $announcement->getKey(),
                        'type' => $attachmentData['type'],
                        'title' => $attachmentData['title'],
                        'path' => $attachmentData['path'],
                        'url' => $attachmentData['url'],
                        'mime' => $attachmentData['mime'],
                        'size' => $attachmentData['size'],
                    ]);
                    $attachment->save();
                }

                $actionName = match ($status) {
                    AnnouncementStatus::Published => 'announcement.published',
                    AnnouncementStatus::Scheduled => 'announcement.scheduled',
                    default => 'announcement.created',
                };

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: $actionName,
                    entityType: 'announcement',
                    entityId: $announcement->getKey(),
                    courseId: $course?->getKey(),
                    changes: ['title' => $announcement->title],
                );

                if ($status === AnnouncementStatus::Published) {
                    DB::afterCommit(function () use ($announcement): void {
                        app(ReminderEngine::class)->triggerAnnouncementPublished($announcement);
                    });
                }

                return $announcement;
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
