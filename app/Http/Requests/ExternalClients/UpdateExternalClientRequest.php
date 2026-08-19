<?php

namespace App\Http\Requests\ExternalClients;

use App\Models\ExternalClient;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExternalClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $externalClient = $this->route('externalClient');

        return $user instanceof User
            && $externalClient instanceof ExternalClient
            && $user->can('update', $externalClient);
    }

    /**
     * Get the validation rules that apply to the request.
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
    public function externalClientData(): array
    {
        $validated = $this->validated();

        return [
            'name' => trim((string) $validated['name']),
        ];
    }
}
