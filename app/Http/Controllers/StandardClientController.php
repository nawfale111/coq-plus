<?php

namespace App\Http\Controllers;

use App\Actions\StandardClients\CreateStandardClient;
use App\Actions\StandardClients\UpdateStandardClient;
use App\Enums\UserRole;
use App\Http\Requests\StandardClients\ListStandardClientsRequest;
use App\Http\Requests\StandardClients\StoreStandardClientRequest;
use App\Http\Requests\StandardClients\UpdateStandardClientRequest;
use App\Models\StandardClient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StandardClientController extends Controller
{
    public function index(ListStandardClientsRequest $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $isAdmin = $actor->isAdmin();
        $lifecycle = $request->lifecycleFilter();
        $search = $request->searchTerm();
        $ownerFilter = $request->ownerFilter();

        $standardClients = StandardClient::query()
            ->with('commercial:id,name,is_active')
            ->when($lifecycle === 'archived', fn (Builder $query) => $query->onlyTrashed())
            ->when($lifecycle === 'all', fn (Builder $query) => $query->withTrashed())
            ->unless($isAdmin, fn (Builder $query) => $query->where('commercial_id', $actor->id))
            ->when($ownerFilter !== null, fn (Builder $query) => $query->where('commercial_id', $ownerFilter))
            ->when(
                $search !== null,
                fn (Builder $query) => $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $search).'%')
            )
            ->orderBy($request->sortColumn(), $request->sortDirection())
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (StandardClient $standardClient): array => [
                'id' => $standardClient->id,
                'name' => $standardClient->name,
                'commercial_id' => $standardClient->commercial_id,
                'commercial_name' => $standardClient->commercial?->name,
                'commercial_is_active' => $standardClient->commercial?->is_active,
                'created_at' => $standardClient->created_at?->toISOString(),
                'deleted_at' => $standardClient->deleted_at?->toISOString(),
            ]);

        return Inertia::render('standard-clients/index', [
            'standardClients' => $standardClients,
            'filters' => [
                'search' => $search ?? '',
                'commercial' => $ownerFilter !== null ? (string) $ownerFilter : '',
                'lifecycle' => $lifecycle,
                'sort' => $request->sortKey(),
                'direction' => $request->sortDirection(),
            ],
            'commercials' => $isAdmin
                ? User::query()
                    ->where('role', UserRole::COMMERCIAL)
                    ->select(['id', 'name', 'is_active'])
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $commercial): array => [
                        'id' => $commercial->id,
                        'name' => $commercial->name,
                        'is_active' => $commercial->is_active,
                    ])
                : [],
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(StoreStandardClientRequest $request, CreateStandardClient $createStandardClient): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $createStandardClient->create($request->clientData(), $actor, $request);

        return to_route('standard-clients.index');
    }

    public function update(
        UpdateStandardClientRequest $request,
        StandardClient $standardClient,
        UpdateStandardClient $updateStandardClient,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $updateStandardClient->update($standardClient, $request->clientData(), $actor, $request);

        return to_route('standard-clients.index');
    }

    public function archive(Request $request, StandardClient $standardClient, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        abort_unless($actor->can('delete', $standardClient), 403);

        $beforeData = CreateStandardClient::auditData($standardClient);

        $standardClient->delete();

        $auditLogger->record(
            event: 'standard_client.archived',
            actor: $actor,
            auditable: $standardClient,
            beforeData: $beforeData,
            afterData: CreateStandardClient::auditData($standardClient),
            request: $request,
        );

        return to_route('standard-clients.index');
    }

    public function restore(Request $request, StandardClient $standardClient, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        abort_unless($actor->can('restore', $standardClient), 403);

        // Soft-delete binding also resolves current records, so reject restores
        // that would record a lifecycle transition which never happened.
        abort_unless($standardClient->trashed(), 404);

        $beforeData = CreateStandardClient::auditData($standardClient);

        $standardClient->restore();

        $auditLogger->record(
            event: 'standard_client.restored',
            actor: $actor,
            auditable: $standardClient,
            beforeData: $beforeData,
            afterData: CreateStandardClient::auditData($standardClient),
            request: $request,
        );

        return to_route('standard-clients.index');
    }
}
