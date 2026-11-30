<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RpcHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'registration_id' => ['required', 'integer', 'exists:registrations,id'],
            'qr_payload' => ['required', 'string', 'max:500'],
            'desk' => ['required', 'string', 'max:50'],
            'receiver_type' => ['required', Rule::in(['self', 'proxy'])],
            'receiver_name' => ['required', 'string', 'max:255'],
            'handed_at' => ['nullable', 'date'],
            'client_uuid' => ['nullable', 'string', 'max:64'],
            'proof' => [Rule::requiredIf(fn (): bool => $this->input('receiver_type') === 'proxy'), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'items_checked' => ['nullable', 'array'],
            'items_checked.*' => ['string', 'max:120'],
            'synced_offline' => ['nullable', 'boolean'],
        ];
    }
}
