<?php

namespace App\Models;

use App\Enums\AttachmentType;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'title', 'url'])]
class AnnouncementAttachment extends Model
{
    use BelongsToClass, HasFactory;

    protected function casts(): array
    {
        return [
            'type' => AttachmentType::class,
            'size' => 'integer',
        ];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }
}
