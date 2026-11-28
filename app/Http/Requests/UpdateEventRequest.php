<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'city_id' => ['sometimes', 'required', 'integer', 'exists:cities,id'],
            'start_at' => ['sometimes', 'required', 'date'],
            'registration_close' => ['sometimes', 'required', 'date', 'before:start_at'],
            'venue' => ['sometimes', 'required', 'string', 'max:255'],
            'gpx_path' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
