<?php

namespace App\Http\Requests;

use App\Models\JerseySize;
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
            'stocks.*.size' => ['required', Rule::exists(JerseySize::class, 'size')],
            'stocks.*.prepared' => ['required', 'integer', 'min:0'],
        ];
    }
}
