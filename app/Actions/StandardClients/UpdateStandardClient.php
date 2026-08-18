<?php

namespace App\Actions\StandardClients;

use App\Models\StandardClient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateStandardClient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string}  $input
     */
    public function update(StandardClient $standardClient, array $input, User $actor, ?Request $request = null): StandardClient
    {
        return DB::transaction(function () use ($standardClient, $input, $actor, $request): StandardClient {
            $beforeData = CreateStandardClient::auditData($standardClient);

            $standardClient->fill(['name' => trim($input['name'])]);
            $standardClient->save();

            $this->auditLogger->record(
                event: 'standard_client.updated',
                actor: $actor,
                auditable: $standardClient,
                beforeData: $beforeData,
                afterData: CreateStandardClient::auditData($standardClient),
                request: $request,
            );

            return $standardClient;
        });
    }
}
