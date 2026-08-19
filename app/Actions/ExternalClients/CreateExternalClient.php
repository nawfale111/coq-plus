<?php

namespace App\Actions\ExternalClients;

use App\Models\ExternalClient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreateExternalClient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string}  $input
     */
    public function create(array $input, User $actor, ?Request $request = null): ExternalClient
    {
        return DB::transaction(function () use ($input, $actor, $request): ExternalClient {
            $externalClient = new ExternalClient;
            $externalClient->name = trim($input['name']);
            $externalClient->save();

            $this->auditLogger->record(
                event: 'external_client.created',
                actor: $actor,
                auditable: $externalClient,
                afterData: self::auditData($externalClient),
                request: $request,
            );

            return $externalClient;
        });
    }

    /**
     * @return array{id: int, name: string, deleted_at: string|null}
     */
    public static function auditData(ExternalClient $externalClient): array
    {
        return [
            'id' => $externalClient->id,
            'name' => $externalClient->name,
            'deleted_at' => $externalClient->deleted_at?->toISOString(),
        ];
    }
}
