<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProfileSettingsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $memberships = $request->user()
            ->classMemberships()
            ->where('status', MemberStatus::Active->value)
            ->with(['classroom', 'notificationSetting'])
            ->get();

        return view('settings.profile', [
            'memberships' => $memberships,
            'vapidPublicKey' => (string) config('classhub.web_push.public_key', ''),
        ]);
    }
}
