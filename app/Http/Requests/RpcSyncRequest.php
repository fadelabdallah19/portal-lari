<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'items.*.items_checked' => ['nullable', 'array'],
            'items.*.items_checked.*' => ['string', 'max:120'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->input('items', []) as $index => $item) {
                    if (($item['receiver_type'] ?? null) === 'proxy') {
                        $validator->errors()->add("items.{$index}.receiver_type", 'Pengambilan oleh perwakilan harus disinkronkan saat online agar bukti foto dapat diunggah.');
                    }
                }
            },
        ];
    }
}
