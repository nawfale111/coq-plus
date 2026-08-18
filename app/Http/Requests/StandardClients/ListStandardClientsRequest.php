<?php

namespace App\Http\Requests\StandardClients;

use App\Enums\UserRole;
use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListStandardClientsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', StandardClient::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'commercial' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::COMMERCIAL->value),
            ],
            'lifecycle' => ['nullable', Rule::in(['current', 'archived', 'all'])],
            'sort' => ['nullable', Rule::in(['name', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * The owner filter is a presentation convenience for administrators only.
     * It never widens a commercial user's scope, which is applied separately.
     */
    public function ownerFilter(): ?int
    {
        if (! $this->actorIsAdmin()) {
            return null;
        }

        $validated = $this->validated();

        return isset($validated['commercial']) ? (int) $validated['commercial'] : null;
    }

    public function lifecycleFilter(): string
    {
        $validated = $this->validated();

        return (string) ($validated['lifecycle'] ?? 'current');
    }

    public function searchTerm(): ?string
    {
        $validated = $this->validated();
        $search = trim((string) ($validated['search'] ?? ''));

        return $search === '' ? null : $search;
    }

    public function sortColumn(): string
    {
        $validated = $this->validated();

        return match ($validated['sort'] ?? 'name') {
            'created_at' => 'created_at',
            default => 'name',
        };
    }

    public function sortKey(): string
    {
        $validated = $this->validated();

        return (string) ($validated['sort'] ?? 'name');
    }

    /**
     * @return 'asc'|'desc'
     */
    public function sortDirection(): string
    {
        $validated = $this->validated();

        return ($validated['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
    }

    private function actorIsAdmin(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isAdmin();
    }
}
