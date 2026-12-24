<?php

namespace App\Actions\Announcement;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\AnnouncementStatus;
use App\Enums\AttachmentType;
use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class UpdateAnnouncement
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $newAttachments
     * @param  array<int, int>  $removeAttachmentIds
     */
    public function execute(
        Classroom $classroom,
        Announcement $announcement,
        ?Course $course,
        User $user,
        array $data,
        string $publishMode,
        ?CarbonInterface $publishAt = null,
        ?bool $isPinned = null,
        array $newAttachments = [],
        array $removeAttachmentIds = [],
    ): Announcement {
        $storedPaths = [];

        try {
            $preparedAttachments = [];
            foreach ($newAttachments as $item) {
                $type = AttachmentType::from((string) $item['type']);

                if ($type === AttachmentType::File) {
                    /** @var UploadedFile $file */
                    $file = $item['file'];
                    $path = Storage::disk('local')->putFile('announcements/attachments', $file);
                    $storedPaths[] = $path;

                    $sanitizedOriginal = $this->sanitizeFilename($file->getClientOriginalName());
                    $title = trim((string) ($item['title'] ?? '')) !== ''
                        ? trim((string) ($item['title']))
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

            return DB::transaction(function () use ($classroom, $announcement, $course, $user, $data, $publishMode, $publishAt, $isPinned, $preparedAttachments, $removeAttachmentIds): Announcement {
                $alreadyVisible = $announcement->isVisibleToMembers();

                $announcement->fill($data);
                $announcement->forceFill([
                    'course_id' => $course?->getKey(),
                ]);

                if ($isPinned !== null) {
                    $announcement->forceFill(['is_pinned' => $isPinned]);
                }

                if ($alreadyVisible) {
                    if ($announcement->status !== AnnouncementStatus::Published) {
                        $announcement->forceFill([
                            'status' => AnnouncementStatus::Published,
                            'published_at' => $announcement->published_at ?? $announcement->publish_at ?? now(),
                        ]);
                    }
                } else {
                    if ($publishMode === 'publish') {
                        $announcement->forceFill([
                            'status' => AnnouncementStatus::Published,
                            'publish_at' => null,
                            'published_at' => now(),
                        ]);
                    } elseif ($publishMode === 'schedule') {
                        $announcement->forceFill([
                            'status' => AnnouncementStatus::Scheduled,
                            'publish_at' => $publishAt,
                            'published_at' => null,
                        ]);
                    } else {
                        $announcement->forceFill([
                            'status' => AnnouncementStatus::Draft,
                            'publish_at' => null,
                            'published_at' => null,
                        ]);
                    }
                }

                $announcement->save();

                $pathsToDelete = [];
                if ($removeAttachmentIds !== []) {
                    $toRemove = AnnouncementAttachment::query()
                        ->where('announcement_id', $announcement->getKey())
                        ->where('class_id', $classroom->getKey())
                        ->whereIn('id', $removeAttachmentIds)
                        ->get();

                    foreach ($toRemove as $attachment) {
                        if ($attachment->path !== null) {
                            $pathsToDelete[] = $attachment->path;
                        }
                        $attachment->delete();
                    }
                }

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

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'announcement.updated',
                    entityType: 'announcement',
                    entityId: $announcement->getKey(),
                    courseId: $course?->getKey(),
                    changes: ['title' => $announcement->title],
                );

                if ($pathsToDelete !== []) {
                    DB::afterCommit(function () use ($pathsToDelete): void {
                        Storage::disk('local')->delete($pathsToDelete);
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
