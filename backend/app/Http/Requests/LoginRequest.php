<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validates POST /api/auth/login (only the shape; the password itself is
 * checked in AuthController).
 */
class LoginRequest extends FormRequest
{
    /** Same normalization as on registration, so "Jane@x.com" finds "jane@x.com". */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
