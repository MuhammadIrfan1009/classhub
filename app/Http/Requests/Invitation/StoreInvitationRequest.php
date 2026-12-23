<?php

namespace App\Http\Requests\Invitation;

use App\Models\Classroom;
use App\Models\Invitation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('class');

        return $classroom instanceof Classroom
            && ($this->user()?->can('create', [Invitation::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expires_at' => ['nullable', 'date'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function expiresAtUtc(): ?CarbonImmutable
    {
        $raw = $this->validated('expires_at');

        if ($raw === null || $raw === '') {
            return null;
        }

        return CarbonImmutable::parse($raw, config('classhub.timezone'))->utc();
    }
}
