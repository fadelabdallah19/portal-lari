<?php

namespace App\Http\Requests;

use App\Models\JerseySize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            'participants.*.jersey_size' => ['required', Rule::exists(JerseySize::class, 'size')],
            'participants.*.waiver' => ['accepted'],
        ];
    }

    /**
     * Return checkout data with values normalized to the action's input types.
     *
     * @return array{
     *     category_id: int,
     *     rpc_slot_id: int|null,
     *     promo_code: string|null,
     *     proxy_name: string|null,
     *     participants: array<int, array{name: string, email: string, birth_date: string, jersey_size: string, waiver: bool}>
     * }
     */
    public function checkoutData(): array
    {
        $data = $this->validated();
        $participants = $data['participants'] ?? null;

        if (! is_array($participants)) {
            throw ValidationException::withMessages(['participants' => 'Data peserta tidak valid.']);
        }

        $normalizedParticipants = [];

        foreach ($participants as $participant) {
            if (! is_array($participant)) {
                throw ValidationException::withMessages(['participants' => 'Data peserta tidak valid.']);
            }

            $normalizedParticipants[] = [
                'name' => (string) $participant['name'],
                'email' => (string) $participant['email'],
                'birth_date' => (string) $participant['birth_date'],
                'jersey_size' => (string) $participant['jersey_size'],
                'waiver' => (bool) $participant['waiver'],
            ];
        }

        $categoryId = $data['category_id'] ?? null;
        $rpcSlotId = $data['rpc_slot_id'] ?? null;

        if (! is_numeric($categoryId) || ($rpcSlotId !== null && ! is_numeric($rpcSlotId))) {
            throw ValidationException::withMessages(['category_id' => 'Kategori atau slot RPC tidak valid.']);
        }

        return [
            'category_id' => (int) $categoryId,
            'rpc_slot_id' => $rpcSlotId === null ? null : (int) $rpcSlotId,
            'promo_code' => isset($data['promo_code']) ? (string) $data['promo_code'] : null,
            'proxy_name' => isset($data['proxy_name']) ? (string) $data['proxy_name'] : null,
            'participants' => $normalizedParticipants,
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
