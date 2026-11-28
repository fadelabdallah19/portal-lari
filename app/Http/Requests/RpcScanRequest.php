<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RpcScanRequest extends FormRequest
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
            'qr_payload' => ['required', 'string', 'max:500'],
            'desk' => ['nullable', 'string', 'max:50'],
        ];
    }
}
