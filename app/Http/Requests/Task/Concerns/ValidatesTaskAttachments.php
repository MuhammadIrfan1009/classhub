<?php

namespace App\Http\Requests\Task\Concerns;

use App\Enums\AttachmentType;
use Closure;
use Illuminate\Validation\Rule;

trait ValidatesTaskAttachments
{
    /**
     * @return array<string, mixed>
     */
    protected function httpUrlRules(): array
    {
        return [
            'url',
            'max:2048',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value)) {
                    return;
                }

                $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                if (! in_array($scheme, ['http', 'https'], true)) {
                    $fail('Tautan harus menggunakan protokol http atau https.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function attachmentRules(int $maxTotal = 5): array
    {
        return [
            'attachments' => ['nullable', 'array', "max:{$maxTotal}"],
            'attachments.*.type' => ['required', Rule::enum(AttachmentType::class)],
            'attachments.*.title' => ['nullable', 'string', 'max:255'],
            'attachments.*.url' => array_merge(
                ['required_if:attachments.*.type,link', 'nullable'],
                $this->httpUrlRules()
            ),
            'attachments.*.file' => [
                'required_if:attachments.*.type,file',
                'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png',
                'max:10240',
            ],
        ];
    }
}
