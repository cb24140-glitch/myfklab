<?php

namespace App\Http\Requests\Module1\Auth;

use App\Models\User;
use App\Support\PasswordLimit;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'Enter your University ID or email.',
            'password.required' => 'Enter your password.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Only strings are normalised; anything else (such as an array) is left for the rules to reject.
        $identifier = $this->input('identifier');

        if (is_string($identifier)) {
            $this->merge(['identifier' => trim($identifier)]);
        }
    }

    /**
     * Checks the credentials without signing anyone in, so the caller can decide what a
     * Pending or Rejected account sees before a session is ever created for it.
     *
     * @throws ValidationException
     */
    public function authenticatedUser(): User
    {
        $this->ensureIsNotRateLimited();

        $guard = Auth::guard('web');

        // No stored password is longer than bcrypt's 72 bytes, and bcrypt would compare only the first 72,
        // so a longer value is simply wrong. It is rejected before the check so it can never match by prefix.
        if (PasswordLimit::exceeded($this->input('password')) || ! $guard->validate($this->credentials())) {
            RateLimiter::hit($this->throttleKey(), self::LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                'form' => 'The University ID, email or password is incorrect.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        return $guard->getLastAttempted();
    }

    private function credentials(): array
    {
        $identifier = $this->string('identifier')->toString();

        return [
            str_contains($identifier, '@') ? 'email' : 'university_id' => $identifier,
            'password' => $this->string('password')->toString(),
        ];
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form' => "Too many sign-in attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->input('identifier')).'|'.$this->ip());
    }
}
