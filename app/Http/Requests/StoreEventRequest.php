<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'start_at' => ['required', 'date', 'after:now'],
            'registration_close' => ['required', 'date', 'before:start_at'],
            'venue' => ['required', 'string', 'max:255'],
            'gpx_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
