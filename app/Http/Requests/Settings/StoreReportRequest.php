<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'details' => $this->input('details') !== null ? trim((string) $this->input('details')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reportable_type' => ['required', 'in:user,post,comment'],
            'reportable_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'in:spam,harassment,nudity,hate_speech,misinformation,other'],
            'details' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
