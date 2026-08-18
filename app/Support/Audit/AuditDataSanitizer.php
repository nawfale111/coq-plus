<?php

namespace App\Support\Audit;

use BackedEnum;
use DateTimeInterface;
use UnitEnum;

final class AuditDataSanitizer
{
    public const REDACTED = '[REDACTED]';

    private const SENSITIVE_KEY_PARTS = [
        'api_key',
        'credential',
        'password',
        'recovery_code',
        'secret',
        'session',
        'token',
    ];

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    public function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        /** @var array<string, mixed> $sanitized */
        $sanitized = $this->sanitizeArray($data);

        return $sanitized;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitizeArray(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $sanitized[$key] = self::REDACTED;

                continue;
            }

            $sanitized[$key] = $this->sanitizeValue($value);
        }

        return $sanitized;
    }

    private function sanitizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->sanitizeArray($value);
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value === null || is_scalar($value)) {
            return $value;
        }

        return '[UNSUPPORTED]';
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalizedKey = strtolower(str_replace(['-', '.', ' '], '_', $key));

        foreach (self::SENSITIVE_KEY_PARTS as $sensitiveKeyPart) {
            if (str_contains($normalizedKey, $sensitiveKeyPart)) {
                return true;
            }
        }

        return false;
    }
}
