<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromoCodeRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::in(['nominal', 'percent'])],
            'value' => ['required', 'integer', 'min:0'],
            'max_use' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
