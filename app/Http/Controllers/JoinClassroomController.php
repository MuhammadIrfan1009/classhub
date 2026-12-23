<?php

namespace App\Http\Controllers;

use App\Actions\Membership\JoinClassroomByCode;
use App\Http\Requests\Membership\JoinClassroomRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JoinClassroomController extends Controller
{
    public function create(): View
    {
        return view('classes.join');
    }

    public function store(JoinClassroomRequest $request, JoinClassroomByCode $action): RedirectResponse
    {
        $result = $action->execute($request->user(), $request->validated('code'));

        if ($result['already_member']) {
            return redirect()
                ->route('classes.show', $result['classroom'])
                ->with('status', 'Anda sudah menjadi anggota aktif kelas ini.');
        }

        if ($result['pending']) {
            return redirect()
                ->route('classes.index')
                ->with('status', 'Permintaan bergabung telah dikirim dan sedang menunggu persetujuan admin.');
        }

        return redirect()
            ->route('classes.show', $result['classroom'])
            ->with('status', 'Berhasil bergabung ke kelas.');
    }
}
