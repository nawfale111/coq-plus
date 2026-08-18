<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateInternalUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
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
    public function store(StoreUserRequest $request, CreateInternalUser $createInternalUser): RedirectResponse
    {
        $createInternalUser->create($request->only([
            'name',
            'email',
            'password',
            'password_confirmation',
            'role',
        ]));

        return to_route('admin.users.index');
    }

    /**
     * Update an internally managed user account.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $user->name = (string) $validated['name'];
        $user->email = (string) $validated['email'];
        $user->role = UserRole::from((string) $validated['role']);
        $user->save();

        return to_route('admin.users.index');
    }

    /**
     * Deactivate an internally managed user account.
     */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor instanceof User && $actor->is($user)) {
            throw ValidationException::withMessages([
                'user' => __('You cannot deactivate your own account.'),
            ]);
        }

        $user->forceFill(['is_active' => false])->save();

        return to_route('admin.users.index');
    }

    /**
     * Reactivate an internally managed user account.
     */
    public function reactivate(User $user): RedirectResponse
    {
        $user->forceFill(['is_active' => true])->save();

        return to_route('admin.users.index');
    }
}
