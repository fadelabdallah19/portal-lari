<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'qr_payload' => ['nullable', 'string', 'max:500'],
            'lookup' => ['nullable', 'string', 'max:120'],
            'desk' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (blank($this->input('qr_payload')) && blank($this->input('lookup'))) {
                    $validator->errors()->add('qr_payload', 'Pindai QR atau masukkan BIB/nama peserta.');
                }
            },
        ];
    }
}
