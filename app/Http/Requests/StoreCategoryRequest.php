<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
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
            'distance_id' => ['required', 'integer', 'exists:distances,id'],
            'name' => ['required', 'string', 'max:255'],
            'bib_prefix' => ['required', 'string', 'max:10'],
            'quota' => ['required', 'integer', 'min:1'],
            'min_age' => ['required', 'integer', 'min:0', 'max:100'],
            'cutoff_minutes' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
