<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class AuditLogger
{
    public function __construct(private readonly AuditDataSanitizer $sanitizer) {}

    /**
     * @param  array<string, mixed>|null  $beforeData
     * @param  array<string, mixed>|null  $afterData
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $event,
        ?User $actor = null,
        ?Model $auditable = null,
        ?array $beforeData = null,
        ?array $afterData = null,
        ?array $metadata = null,
        ?Request $request = null,
    ): AuditLog {
        $event = trim($event);

        if ($event === '') {
            throw new InvalidArgumentException('Audit event must not be empty.');
        }

        /** @var AuditLog $auditLog */
        $auditLog = AuditLog::query()->create([
            'actor_user_id' => $actor?->id,
            'event' => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable === null ? null : (int) $auditable->getKey(),
            'before_data' => $this->sanitizer->sanitize($beforeData),
            'after_data' => $this->sanitizer->sanitize($afterData),
            'ip_address' => $request?->ip(),
            'user_agent' => $request === null ? null : substr((string) $request->userAgent(), 0, 1024),
            'metadata' => $this->sanitizer->sanitize($metadata),
        ]);

        return $auditLog;
    }
}
