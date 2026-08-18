<?php

namespace App\Http\Requests\StandardClients;

use App\Models\StandardClient;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStandardClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $standardClient = $this->route('standardClient');

        return $user instanceof User
            && $standardClient instanceof StandardClient
            && $user->can('update', $standardClient);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Ownership is immutable in P2-02, so `commercial_id` is deliberately not
     * part of the update payload.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array{name: string}
     */
    public function clientData(): array
    {
        $validated = $this->validated();

        return [
            'name' => trim((string) $validated['name']),
        ];
    }
}
