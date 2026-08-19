<?php

namespace App\Http\Controllers;

use App\Actions\ExternalClients\CreateExternalClient;
use App\Actions\ExternalClients\UpdateExternalClient;
use App\Http\Requests\ExternalClients\ListExternalClientsRequest;
use App\Http\Requests\ExternalClients\StoreExternalClientRequest;
use App\Http\Requests\ExternalClients\UpdateExternalClientRequest;
use App\Models\ExternalClient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExternalClientController extends Controller
{
    /**
     * External clients are global records, so the listing is intentionally not
     * owner-scoped. Both internal sales roles see the same rows.
     */
    public function index(ListExternalClientsRequest $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $canManageExternalClients = $actor->isAdmin();
        $lifecycle = $request->lifecycleFilter();
        $search = $request->searchTerm();

        $externalClients = ExternalClient::query()
            ->when($lifecycle === 'archived', fn (Builder $query) => $query->onlyTrashed())
            ->when($lifecycle === 'all', fn (Builder $query) => $query->withTrashed())
            ->when(
                $search !== null,
                fn (Builder $query) => $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $search).'%')
            )
            ->orderBy($request->sortColumn(), $request->sortDirection())
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ExternalClient $externalClient): array => [
                'id' => $externalClient->id,
                'name' => $externalClient->name,
                'created_at' => $externalClient->created_at?->toISOString(),
                'deleted_at' => $externalClient->deleted_at?->toISOString(),
            ]);

        return Inertia::render('external-clients/index', [
            'externalClients' => $externalClients,
            'filters' => [
                'search' => $search ?? '',
                'lifecycle' => $lifecycle,
                'sort' => $request->sortKey(),
                'direction' => $request->sortDirection(),
            ],
            'canManageExternalClients' => $canManageExternalClients,
        ]);
    }

    public function store(StoreExternalClientRequest $request, CreateExternalClient $createExternalClient): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $createExternalClient->create($request->externalClientData(), $actor, $request);

        return to_route('external-clients.index');
    }

    public function update(
        UpdateExternalClientRequest $request,
        ExternalClient $externalClient,
        UpdateExternalClient $updateExternalClient,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        // Authorization already ran in the form request; only now may the
        // archived state of the record affect the response.
        abort_if($externalClient->trashed(), 404);

        $updateExternalClient->update($externalClient, $request->externalClientData(), $actor, $request);

        return to_route('external-clients.index');
    }

    public function archive(Request $request, ExternalClient $externalClient, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        abort_unless($actor->can('delete', $externalClient), 403);

        // Soft-delete binding also resolves archived records, so reject
        // re-archiving rather than recording a transition that never happened.
        abort_if($externalClient->trashed(), 404);

        $beforeData = CreateExternalClient::auditData($externalClient);

        $externalClient->delete();

        $auditLogger->record(
            event: 'external_client.archived',
            actor: $actor,
            auditable: $externalClient,
            beforeData: $beforeData,
            afterData: CreateExternalClient::auditData($externalClient),
            request: $request,
        );

        return to_route('external-clients.index');
    }

    public function restore(Request $request, ExternalClient $externalClient, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        abort_unless($actor->can('restore', $externalClient), 403);

        // Soft-delete binding also resolves current records, so reject restores
        // that would record a lifecycle transition which never happened.
        abort_unless($externalClient->trashed(), 404);

        $beforeData = CreateExternalClient::auditData($externalClient);

        $externalClient->restore();

        $auditLogger->record(
            event: 'external_client.restored',
            actor: $actor,
            auditable: $externalClient,
            beforeData: $beforeData,
            afterData: CreateExternalClient::auditData($externalClient),
            request: $request,
        );

        return to_route('external-clients.index');
    }
}
