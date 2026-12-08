<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $this->user() !== null && $post !== null && $this->user()->id === $post->user_id;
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
            'caption' => ['nullable', 'string', 'max:2200'],
            'location' => ['nullable', 'string', 'max:120'],
            'comments_disabled' => ['boolean'],
        ];
    }
}
