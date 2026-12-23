<?php

namespace App\Http\Controllers;

use App\Actions\Membership\ApproveMember;
use App\Actions\Membership\LeaveClassroom;
use App\Actions\Membership\RejectMember;
use App\Actions\Membership\RemoveMember;
use App\Enums\MemberStatus;
use App\Models\ClassMember;
use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassMemberController extends Controller
{
    public function index(Classroom $class): View
    {
        Gate::authorize('viewAny', [ClassMember::class, $class]);

        $pendingMembers = $class->members()
            ->with('user')
            ->where('status', MemberStatus::Pending->value)
            ->latest('id')
            ->get();

        $activeMembers = $class->members()
            ->with('user')
            ->where('status', MemberStatus::Active->value)
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('joined_at')
            ->paginate(20);

        return view('classes.members', [
            'classroom' => $class,
            'pendingMembers' => $pendingMembers,
            'activeMembers' => $activeMembers,
        ]);
    }

    public function approve(Request $request, Classroom $class, ClassMember $member, ApproveMember $action): RedirectResponse
    {
        if ($member->class_id !== $class->getKey()) {
            abort(404);
        }

        Gate::authorize('approve', [$member, $class]);

        $action->execute($class, $member, $request->user());

        return redirect()
            ->route('classes.members.index', $class)
            ->with('status', 'Anggota berhasil disetujui.');
    }

    public function reject(Request $request, Classroom $class, ClassMember $member, RejectMember $action): RedirectResponse
    {
        if ($member->class_id !== $class->getKey()) {
            abort(404);
        }

        Gate::authorize('reject', [$member, $class]);

        $action->execute($class, $member, $request->user());

        return redirect()
            ->route('classes.members.index', $class)
            ->with('status', 'Permintaan bergabung ditolak.');
    }

    public function destroy(Request $request, Classroom $class, ClassMember $member, RemoveMember $action): RedirectResponse
    {
        if ($member->class_id !== $class->getKey()) {
            abort(404);
        }

        Gate::authorize('remove', [$member, $class]);

        $action->execute($class, $member, $request->user());

        return redirect()
            ->route('classes.members.index', $class)
            ->with('status', 'Anggota dikeluarkan dari kelas.');
    }

    public function leave(Request $request, Classroom $class, LeaveClassroom $action): RedirectResponse
    {
        Gate::authorize('leave', [ClassMember::class, $class]);

        $action->execute($class, $request->user());

        return redirect()
            ->route('classes.index')
            ->with('status', 'Anda telah keluar dari kelas.');
    }
}
