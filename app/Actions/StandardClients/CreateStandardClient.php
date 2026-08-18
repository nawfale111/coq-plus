<?php

namespace App\Actions\StandardClients;

use App\Models\StandardClient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreateStandardClient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string, commercial_id: int}  $input
     */
    public function create(array $input, User $actor, ?Request $request = null): StandardClient
    {
        return DB::transaction(function () use ($input, $actor, $request): StandardClient {
            $standardClient = new StandardClient;
            $standardClient->name = trim($input['name']);
            $standardClient->commercial_id = $input['commercial_id'];
            $standardClient->save();

            $this->auditLogger->record(
                event: 'standard_client.created',
                actor: $actor,
                auditable: $standardClient,
                afterData: self::auditData($standardClient),
                request: $request,
            );

            return $standardClient;
        });
    }

    /**
     * @return array{id: int, name: string, commercial_id: int, deleted_at: string|null}
     */
    public static function auditData(StandardClient $standardClient): array
    {
        return [
            'id' => $standardClient->id,
            'name' => $standardClient->name,
            'commercial_id' => $standardClient->commercial_id,
            'deleted_at' => $standardClient->deleted_at?->toISOString(),
        ];
    }
}
