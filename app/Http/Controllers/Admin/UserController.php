<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateInternalUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List internal user accounts for administration.
     */
    public function index(): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => User::query()
                ->select(['id', 'name', 'email', 'role', 'is_active', 'created_at', 'updated_at'])
                ->orderBy('name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                    'is_active' => $user->is_active,
                    'created_at' => $user->created_at?->toISOString(),
                    'updated_at' => $user->updated_at?->toISOString(),
                ]),
        ]);
    }

    /**
     * Create an internally managed user account.
     */
    public function store(
        StoreUserRequest $request,
        CreateInternalUser $createInternalUser,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $user = $createInternalUser->create($request->only([
            'name',
            'email',
            'password',
            'password_confirmation',
            'role',
        ]));

        $actor = $request->user();

        $auditLogger->record(
            event: 'internal_user.created',
            actor: $actor instanceof User ? $actor : null,
            auditable: $user,
            afterData: $this->userAuditData($user),
            request: $request,
        );

        return to_route('admin.users.index');
    }

    /**
     * Update an internally managed user account.
     */
    public function update(UpdateUserRequest $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validated();
        $beforeData = $this->userAuditData($user);

        $user->name = (string) $validated['name'];
        $user->email = (string) $validated['email'];
        $user->role = UserRole::from((string) $validated['role']);
        $roleChanged = $user->isDirty('role');
        $user->save();

        $actor = $request->user();

        $auditLogger->record(
            event: $roleChanged ? 'internal_user.role_changed' : 'internal_user.updated',
            actor: $actor instanceof User ? $actor : null,
            auditable: $user,
            beforeData: $beforeData,
            afterData: $this->userAuditData($user),
            request: $request,
        );

        return to_route('admin.users.index');
    }

    /**
     * Deactivate an internally managed user account.
     */
    public function deactivate(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $request->user();

        if ($actor instanceof User && $actor->is($user)) {
            throw ValidationException::withMessages([
                'user' => __('You cannot deactivate your own account.'),
            ]);
        }

        $beforeData = $this->userAuditData($user);

        $user->forceFill(['is_active' => false])->save();

        $auditLogger->record(
            event: 'internal_user.deactivated',
            actor: $actor instanceof User ? $actor : null,
            auditable: $user,
            beforeData: $beforeData,
            afterData: $this->userAuditData($user),
            request: $request,
        );

        return to_route('admin.users.index');
    }

    /**
     * Reactivate an internally managed user account.
     */
    public function reactivate(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $actor = $request->user();
        $beforeData = $this->userAuditData($user);

        $user->forceFill(['is_active' => true])->save();

        $auditLogger->record(
            event: 'internal_user.reactivated',
            actor: $actor instanceof User ? $actor : null,
            auditable: $user,
            beforeData: $beforeData,
            afterData: $this->userAuditData($user),
            request: $request,
        );

        return to_route('admin.users.index');
    }

    /**
     * @return array{id: int, name: string, email: string, role: string|null, is_active: bool}
     */
    private function userAuditData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value,
            'is_active' => $user->isActive(),
        ];
    }
}
