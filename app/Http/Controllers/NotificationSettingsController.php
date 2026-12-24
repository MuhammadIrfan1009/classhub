<?php

namespace App\Http\Controllers;

use App\Actions\Notification\UpdateNotificationSettings;
use App\Enums\MemberStatus;
use App\Http\Requests\Notification\UpdateNotificationSettingsRequest;
use Illuminate\Http\RedirectResponse;

class NotificationSettingsController extends Controller
{
    public function update(
        UpdateNotificationSettingsRequest $request,
        int $membership,
        UpdateNotificationSettings $action,
    ): RedirectResponse {
        $classMember = $request->user()
            ->classMemberships()
            ->whereKey($membership)
            ->where('status', MemberStatus::Active->value)
            ->firstOrFail();

        $action->execute($classMember, $request->validated());

        return redirect()
            ->route('profile.edit')
            ->with('status', 'notification-settings-updated');
    }
}
