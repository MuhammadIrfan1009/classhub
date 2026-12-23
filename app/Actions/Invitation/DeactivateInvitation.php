<?php

namespace App\Actions\Invitation;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Models\Classroom;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeactivateInvitation
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    public function execute(Classroom $classroom, Invitation $invitation, User $user): Invitation
    {
        return DB::transaction(function () use ($classroom, $invitation, $user): Invitation {
            if ($invitation->is_active) {
                $invitation->forceFill(['is_active' => false])->save();

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: 'invitation.deactivated',
                    entityType: 'invitation',
                    entityId: $invitation->getKey(),
                    changes: ['is_active' => ['before' => true, 'after' => false]],
                );
            }

            return $invitation;
        });
    }
}
