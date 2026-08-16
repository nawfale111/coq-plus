<?php

namespace App\Actions\Users;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateInternalUser
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create an internally managed user account.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::enum(UserRole::class)],
        ])->validate();

        $user = new User;
        $user->name = (string) $validated['name'];
        $user->email = (string) $validated['email'];
        $user->password = (string) $validated['password'];
        $user->role = $validated['role'] instanceof UserRole
            ? $validated['role']
            : UserRole::from((string) $validated['role']);
        $user->is_active = true;
        $user->save();

        return $user;
    }
}
