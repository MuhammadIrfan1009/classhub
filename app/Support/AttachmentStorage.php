<?php

namespace App\Support;

use App\Enums\AttachmentType;
use App\Models\AnnouncementAttachment;
use App\Models\Classroom;
use App\Models\Document;
use App\Models\TaskAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentStorage
{
    public static function maxClassBytes(): int
    {
        return max(1, (int) config('classhub.max_storage_mb', 500)) * 1024 * 1024;
    }

    public static function classUsedBytes(Classroom $classroom): int
    {
        $classId = $classroom->getKey();

        $documentBytes = (int) Document::withTrashed()
            ->where('class_id', $classId)
            ->where('type', AttachmentType::File->value)
            ->sum('size');

        $taskBytes = (int) TaskAttachment::query()
            ->where('class_id', $classId)
            ->where('type', AttachmentType::File->value)
            ->sum('size');

        $announcementBytes = (int) AnnouncementAttachment::query()
            ->where('class_id', $classId)
            ->where('type', AttachmentType::File->value)
            ->sum('size');

        return $documentBytes + $taskBytes + $announcementBytes;
    }

    /**
     * @throws ValidationException
     */
    public static function ensureWithinQuota(Classroom $classroom, int $deltaBytes, string $errorKey = 'attachments'): void
    {
        if ($deltaBytes <= 0) {
            return;
        }

        Classroom::query()->lockForUpdate()->findOrFail($classroom->getKey());

        $used = self::classUsedBytes($classroom);
        $limit = self::maxClassBytes();

        if (($used + $deltaBytes) > $limit) {
            $limitMb = (int) config('classhub.max_storage_mb', 500);

            throw ValidationException::withMessages([
                $errorKey => "Total penyimpanan kelas melebihi batas {$limitMb} MB.",
            ]);
        }
    }

    /**
     * @return array{path: string, title: string, mime: ?string, size: int}
     */
    public static function storeUploadedFile(UploadedFile $file, string $directory, ?string $customTitle = null): array
    {
        $path = Storage::disk('local')->putFile($directory, $file);
        $sanitizedOriginal = self::sanitizeFilename($file->getClientOriginalName());
        $title = trim((string) $customTitle) !== ''
            ? Str::limit(trim((string) $customTitle), 255, '')
            : $sanitizedOriginal;

        return [
            'path' => $path,
            'title' => $title,
            'mime' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }

    public static function downloadPrivateFile(?string $path, string $title): StreamedResponse
    {
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $baseName = self::sanitizeFilename($title);
        $downloadName = $extension !== '' && ! str_ends_with(strtolower($baseName), '.'.strtolower($extension))
            ? Str::limit($baseName, 200, '').'.'.$extension
            : Str::limit($baseName, 200, '');

        return Storage::disk('local')->download($path, $downloadName);
    }

    public static function sanitizeFilename(string $filename): string
    {
        $base = basename($filename);
        $cleaned = preg_replace('/[^\w\s.\-]/u', '_', $base) ?: 'lampiran';

        return Str::limit(trim($cleaned), 255, '');
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
