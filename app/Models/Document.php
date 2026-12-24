<?php

namespace App\Models;

use App\Enums\AttachmentType;
use App\Enums\DocumentCategory;
use App\Models\Concerns\BelongsToClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category', 'title', 'type', 'url'])]
class Document extends Model
{
    use BelongsToClass, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'type' => AttachmentType::class,
            'size' => 'integer',
        ];
    }

    public function isArchived(): bool
    {
        return $this->trashed();
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
