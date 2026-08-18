<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('admin-only');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $targetUser = $this->route('user');

        return [
            ...$this->profileRules($targetUser instanceof User ? $targetUser->id : null),
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('role')) {
                return;
            }

            $actor = $this->user();
            $targetUser = $this->route('user');

            if (
                $actor instanceof User
                && $targetUser instanceof User
                && $actor->is($targetUser)
                && $this->input('role') !== UserRole::ADMIN->value
            ) {
                $validator->errors()->add('role', __('You cannot remove your own admin role.'));
            }
        });
    }
}
