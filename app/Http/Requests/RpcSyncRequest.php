<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RpcSyncRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.event_id' => ['required', 'integer', 'exists:events,id'],
            'items.*.registration_id' => ['required', 'integer', 'exists:registrations,id'],
            'items.*.qr_payload' => ['required', 'string', 'max:500'],
            'items.*.desk' => ['required', 'string', 'max:50'],
            'items.*.receiver_type' => ['required', Rule::in(['self', 'proxy'])],
            'items.*.receiver_name' => ['required', 'string', 'max:255'],
            'items.*.handed_at' => ['nullable', 'date'],
            'items.*.client_uuid' => ['nullable', 'string', 'max:64'],
        ];
    }
}
