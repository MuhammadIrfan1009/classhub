<?php

namespace App\Actions\Membership;

use App\Actions\ActivityLog\RecordActivityLog;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JoinClassroomByCode
{
    public function __construct(private RecordActivityLog $recordActivityLog) {}

    /**
     * @return array{classroom: Classroom, membership: ClassMember, already_member: bool, pending: bool}
     *
     * @throws ValidationException
     */
    public function execute(User $user, string $rawCode): array
    {
        $code = Str::upper(trim($rawCode));

        return DB::transaction(function () use ($user, $code): array {
            $invitation = Invitation::query()
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if ($invitation === null || ! $invitation->isUsable()) {
                throw ValidationException::withMessages([
                    'code' => 'Kode undangan tidak valid atau sudah tidak berlaku.',
                ]);
            }

            $classroom = Classroom::query()
                ->lockForUpdate()
                ->find($invitation->class_id);

            if ($classroom === null || ! $classroom->isActive()) {
                throw ValidationException::withMessages([
                    'code' => 'Kode undangan tidak valid atau sudah tidak berlaku.',
                ]);
            }

            $existing = ClassMember::query()
                ->where('class_id', $classroom->getKey())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status === MemberStatus::Active) {
                    return [
                        'classroom' => $classroom,
                        'membership' => $existing,
                        'already_member' => true,
                        'pending' => false,
                    ];
                }

                if ($existing->status === MemberStatus::Pending) {
                    return [
                        'classroom' => $classroom,
                        'membership' => $existing,
                        'already_member' => false,
                        'pending' => true,
                    ];
                }

                // Anggota removed selalu kembali sebagai pending; anggota left mengikuti pengaturan kelas.
                $targetStatus = $existing->status === MemberStatus::Removed || $classroom->requires_join_approval
                    ? MemberStatus::Pending
                    : MemberStatus::Active;

                $existing->forceFill([
                    'role' => MemberRole::Member,
                    'status' => $targetStatus,
                    'joined_at' => $targetStatus === MemberStatus::Active ? now() : null,
                    'ended_at' => null,
                ])->save();

                $invitation->increment('used_count');

                $this->recordActivityLog->execute(
                    classroom: $classroom,
                    user: $user,
                    action: $targetStatus === MemberStatus::Active ? 'member.rejoined' : 'member.rejoin_requested',
                    entityType: 'class_member',
                    entityId: $existing->getKey(),
                );

                return [
                    'classroom' => $classroom,
                    'membership' => $existing,
                    'already_member' => false,
                    'pending' => $targetStatus === MemberStatus::Pending,
                ];
            }

            $targetStatus = $classroom->requires_join_approval
                ? MemberStatus::Pending
                : MemberStatus::Active;

            $membership = new ClassMember;
            $membership->forceFill([
                'class_id' => $classroom->getKey(),
                'user_id' => $user->getKey(),
                'role' => MemberRole::Member,
                'status' => $targetStatus,
                'joined_at' => $targetStatus === MemberStatus::Active ? now() : null,
            ]);
            $membership->save();

            $invitation->increment('used_count');

            $this->recordActivityLog->execute(
                classroom: $classroom,
                user: $user,
                action: $targetStatus === MemberStatus::Active ? 'member.joined' : 'member.join_requested',
                entityType: 'class_member',
                entityId: $membership->getKey(),
            );

            return [
                'classroom' => $classroom,
                'membership' => $membership,
                'already_member' => false,
                'pending' => $targetStatus === MemberStatus::Pending,
            ];
        });
    }
}
