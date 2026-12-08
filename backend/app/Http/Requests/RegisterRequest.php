<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Validates POST /api/auth/register.
 * Django equivalent: UserCreationForm (password1/password2 = our password/password_confirmation).
 */
class RegisterRequest extends FormRequest
{
    /**
     * Runs before validation: "  Jane@Example.COM " -> "jane@example.com".
     * PostgreSQL compares text case-sensitively, so without this "Jane@x.com"
     * and "jane@x.com" could become two different accounts.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required', 'string',
                'confirmed',   // must equal the "password_confirmation" field
                'max:72',      // bcrypt only uses the first 72 bytes of a password
                Password::min(8)->letters()->numbers(),
            ],
        ];
    }
}
