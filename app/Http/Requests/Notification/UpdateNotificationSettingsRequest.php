<?php

namespace App\Http\Requests\Notification;

use App\Enums\MemberStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $membershipId = $this->route('membership');
        $user = $this->user();

        return $user !== null && $user->classMemberships()
            ->whereKey($membershipId)
            ->where('status', MemberStatus::Active->value)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'push_enabled' => ['required', 'boolean'],
            'notify_tasks' => ['required', 'boolean'],
            'notify_announcements' => ['required', 'boolean'],
            'notify_events' => ['required', 'boolean'],
            'reminders_enabled' => ['required', 'boolean'],
        ];
    }
}
