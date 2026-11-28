<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJerseyStockRequest extends FormRequest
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
            'stocks' => ['required', 'array'],
            'stocks.*.size' => ['required', Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'])],
            'stocks.*.prepared' => ['required', 'integer', 'min:0'],
        ];
    }
}
