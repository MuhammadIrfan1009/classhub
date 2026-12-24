<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class KnownPushServiceEndpoint implements ValidationRule
{
    private const HOSTS = [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'push.services.mozilla.com',
        'web.push.apple.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::accepts($value)) {
            $fail('Endpoint push tidak valid.');
        }
    }

    public static function accepts(mixed $value): bool
    {
        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($value);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = $parts['port'] ?? null;

        return strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && in_array($host, self::HOSTS, true)
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ($port === null || $port === 443)
            && isset($parts['path'])
            && $parts['path'] !== ''
            && $parts['path'] !== '/';
    }
}
