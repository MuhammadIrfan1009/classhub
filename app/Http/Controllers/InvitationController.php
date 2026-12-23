<?php

namespace App\Http\Controllers;

use App\Actions\Invitation\CreateInvitation;
use App\Actions\Invitation\DeactivateInvitation;
use App\Http\Requests\Invitation\StoreInvitationRequest;
use App\Models\Classroom;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function index(Classroom $class): View
    {
        Gate::authorize('viewAny', [Invitation::class, $class]);

        $invitations = $class->invitations()
            ->latest('id')
            ->paginate(15);

        return view('classes.invitations', [
            'classroom' => $class,
            'invitations' => $invitations,
        ]);
    }

    public function store(StoreInvitationRequest $request, Classroom $class, CreateInvitation $action): RedirectResponse
    {
        $action->execute(
            classroom: $class,
            user: $request->user(),
            expiresAt: $request->expiresAtUtc(),
            maxUses: $request->validated('max_uses'),
            deactivateExisting: false,
        );

        return redirect()
            ->route('classes.invitations.index', $class)
            ->with('status', 'Kode undangan baru berhasil dibuat.');
    }

    public function regenerate(StoreInvitationRequest $request, Classroom $class, CreateInvitation $action): RedirectResponse
    {
        $action->execute(
            classroom: $class,
            user: $request->user(),
            expiresAt: $request->expiresAtUtc(),
            maxUses: $request->validated('max_uses'),
            deactivateExisting: true,
        );

        return redirect()
            ->route('classes.invitations.index', $class)
            ->with('status', 'Kode undangan diperbarui. Semua kode sebelumnya telah dinonaktifkan.');
    }

    public function deactivate(Classroom $class, Invitation $invitation, DeactivateInvitation $action): RedirectResponse
    {
        if ($invitation->class_id !== $class->getKey()) {
            abort(404);
        }

        Gate::authorize('deactivate', [$invitation, $class]);

        $action->execute($class, $invitation, request()->user());

        return redirect()
            ->route('classes.invitations.index', $class)
            ->with('status', 'Kode undangan dinonaktifkan.');
    }
}
