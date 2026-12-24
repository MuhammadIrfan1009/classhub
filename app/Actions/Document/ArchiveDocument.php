<?php

namespace App\Actions\Document;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ArchiveDocument
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Document $document, User $user): Document
    {
        return DB::transaction(function () use ($classroom, $document, $user): Document {
            if (! $document->trashed()) {
                $document->delete();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'document.archived',
                    entityType: 'document',
                    entityId: $document->getKey(),
                    courseId: $document->course_id,
                    changes: ['title' => $document->title],
                );
            }

            return $document;
        });
    }
}
