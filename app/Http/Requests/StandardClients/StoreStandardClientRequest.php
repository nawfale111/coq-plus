<?php

namespace App\Http\Requests\StandardClients;

use App\Enums\UserRole;
use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStandardClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', StandardClient::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The owner field is only accepted from administrators. Commercial users
     * never have it validated, so it can never reach validated input for them.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
        ];

        if ($this->actorIsAdmin()) {
            $rules['commercial_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::COMMERCIAL->value),
            ];
        }

        return $rules;
    }

    /**
     * Resolve the owning commercial on the server.
     *
     * Commercial users always own what they create; any `commercial_id` they
     * submit is ignored rather than trusted.
     *
     * @return array{name: string, commercial_id: int}
     */
    public function clientData(): array
    {
        $validated = $this->validated();

        /** @var User $actor */
        $actor = $this->user();

        return [
            'name' => trim((string) $validated['name']),
            'commercial_id' => $this->actorIsAdmin()
                ? (int) $validated['commercial_id']
                : $actor->id,
        ];
    }

    private function actorIsAdmin(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isAdmin();
    }
}
