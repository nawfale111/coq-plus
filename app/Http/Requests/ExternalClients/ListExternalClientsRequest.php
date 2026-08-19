<?php

namespace App\Http\Requests\ExternalClients;

use App\Models\ExternalClient;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListExternalClientsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', ExternalClient::class);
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
            'lifecycle' => ['nullable', Rule::in(['current', 'archived', 'all'])],
            'sort' => ['nullable', Rule::in(['name', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * Archived lookups are readable by both internal sales roles because
     * external clients are shared records.
     */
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
}
