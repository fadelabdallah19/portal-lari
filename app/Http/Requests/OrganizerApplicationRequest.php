<?php

namespace App\Http\Requests;

use App\Enums\OrganizerStatus;
use Illuminate\Foundation\Http\FormRequest;

class OrganizerApplicationRequest extends FormRequest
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
        $isRevision = in_array(
            $this->user()?->organizer?->status,
            [OrganizerStatus::Revision, OrganizerStatus::Rejected],
            true,
        );
        $fileRule = $isRevision ? 'nullable' : 'required';

        return [
            'name' => ['required', 'string', 'max:255'],
            'document_url' => ['nullable', 'url:http,https', 'max:2048'],
            'community_document' => [$fileRule, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'tax_document' => [$fileRule, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'identity_document' => [$fileRule, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
