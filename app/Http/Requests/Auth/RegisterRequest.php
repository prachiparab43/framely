<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9._]+$/',
                Rule::notIn(self::RESERVED_USERNAMES),
                Rule::unique('users', 'username'),
            ],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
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
        ];
    }
}
