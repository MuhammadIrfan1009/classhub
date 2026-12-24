<?php

namespace App\Models;

use App\Enums\NotificationStatus;
use App\Models\Concerns\BelongsToClass;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['status', 'provider_code', 'detail', 'occurred_at'])]
class NotificationLog extends Model
{
    use BelongsToClass;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'status' => NotificationStatus::class,
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }

    public static function record(
        int $classId,
        int $notificationId,
        NotificationStatus $status,
        ?string $detail = null,
        ?string $providerCode = null,
        ?CarbonInterface $occurredAt = null,
    ): self {
        $log = new self;
        $log->forceFill([
            'class_id' => $classId,
            'notification_id' => $notificationId,
            'status' => $status,
            'provider_code' => $providerCode,
            'detail' => $detail,
            'occurred_at' => $occurredAt ?? now(),
        ])->save();

        return $log;
    }
}
