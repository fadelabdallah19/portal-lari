<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'rpc_slot_id' => ['nullable', 'integer', 'exists:rpc_slots,id'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'proxy_name' => ['nullable', 'string', 'max:255'],
            'participants' => ['required', 'array', 'min:1', 'max:20'],
            'participants.*.name' => ['required', 'string', 'max:255'],
            'participants.*.email' => ['required', 'string', 'email', 'max:255'],
            'participants.*.birth_date' => ['required', 'date', 'before:today'],
            'participants.*.jersey_size' => ['required', Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'])],
            'participants.*.waiver' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participants.*.waiver.accepted' => 'Setiap peserta harus menyetujui waiver event.',
        ];
    }
}
