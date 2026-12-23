<?php

namespace App\Actions\Invitation;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Invitation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CreateInvitation
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(
        Classroom $classroom,
        User $user,
        ?CarbonInterface $expiresAt = null,
        ?int $maxUses = null,
        bool $deactivateExisting = false,
    ): Invitation {
        return DB::transaction(function () use ($classroom, $user, $expiresAt, $maxUses, $deactivateExisting): Invitation {
            if ($deactivateExisting) {
                Invitation::query()
                    ->where('class_id', $classroom->getKey())
                    ->where('is_active', true)
                    ->update(['is_active' => false, 'updated_at' => now()]);
            }

            $invitation = new Invitation;
            $invitation->forceFill([
                'class_id' => $classroom->getKey(),
                'code' => $this->generateUniqueCode(),
                'is_active' => true,
                'expires_at' => $expiresAt?->copy()->utc(),
                'max_uses' => $maxUses,
                'used_count' => 0,
                'created_by' => $user->getKey(),
            ]);
            $invitation->save();

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: $deactivateExisting ? 'invitation.regenerated' : 'invitation.created',
                entityType: 'invitation',
                entityId: $invitation->getKey(),
                changes: [
                    'expires_at' => $invitation->expires_at?->toIso8601String(),
                    'max_uses' => $invitation->max_uses,
                ],
            );

            return $invitation;
        });
    }

    private function generateUniqueCode(int $length = 8): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, $maxIndex)];
            }
        } while (Invitation::query()->where('code', $code)->exists());

        return $code;
    }
}
