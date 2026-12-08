<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'caption' => $this->input('caption') !== null ? trim((string) $this->input('caption')) : null,
            'location' => $this->input('location') !== null ? trim((string) $this->input('location')) : null,
            'comments_disabled' => $this->boolean('comments_disabled'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'media' => ['required', 'array', 'min:1', 'max:10'],
            'media.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:35840'],
            'caption' => ['nullable', 'string', 'max:2200'],
            'location' => ['nullable', 'string', 'max:120'],
            'comments_disabled' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'media.required' => 'Please select at least one image or video to share.',
            'media.max' => 'You can upload up to 10 media files in a single post.',
            'media.*.mimes' => 'Supported media formats are JPG, PNG, WebP, MP4, MOV, and WebM.',
        ];
    }
}
