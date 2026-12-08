<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    private const RESERVED_USERNAMES = [
        'admin',
        'api',
        'auth',
        'email',
        'explore',
        'home',
        'login',
        'logout',
        'messages',
        'notifications',
        'password',
        'posts',
        'profile',
        'register',
        'search',
        'settings',
        'storage',
        'stories',
        'up',
    ];

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->profile !== null;
    }

    protected function prepareForValidation(): void
    {
        $website = trim((string) $this->input('website'));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $website = 'https://'.$website;
        }

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'username' => strtolower(trim((string) $this->input('username'))),
            'bio' => trim((string) $this->input('bio')),
            'website' => $website === '' ? null : $website,
            'is_private' => $this->boolean('is_private'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9._]+$/',
                Rule::notIn(self::RESERVED_USERNAMES),
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'bio' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'is_private' => ['boolean'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Usernames may only contain lowercase letters, numbers, periods, and underscores.',
            'username.not_in' => 'This username is reserved. Please choose another.',
            'website.url' => 'Website must be a valid http or https URL.',
        ];
    }
}
