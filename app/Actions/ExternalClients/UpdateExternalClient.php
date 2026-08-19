<?php

namespace App\Actions\ExternalClients;

use App\Models\ExternalClient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateExternalClient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string}  $input
     */
    public function update(ExternalClient $externalClient, array $input, User $actor, ?Request $request = null): ExternalClient
    {
        return DB::transaction(function () use ($externalClient, $input, $actor, $request): ExternalClient {
            $beforeData = CreateExternalClient::auditData($externalClient);

            $externalClient->fill(['name' => trim($input['name'])]);
            $externalClient->save();

            $this->auditLogger->record(
                event: 'external_client.updated',
                actor: $actor,
                auditable: $externalClient,
                beforeData: $beforeData,
                afterData: CreateExternalClient::auditData($externalClient),
                request: $request,
            );

            return $externalClient;
        });
    }
}
