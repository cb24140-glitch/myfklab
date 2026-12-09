<?php

namespace App\Http\Requests\Module1\Users;

use App\Models\User;
use App\Support\PasswordLimit;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Create or update a user from User management (System Administrators only). Account status is
 * never set here: approval and rejection go through AccountDecisions so the decision is recorded.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_SYSTEM_ADMINISTRATOR;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $creating = $user === null;

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'university_id' => ['bail', 'required', 'string', 'max:20', 'alpha_dash:ascii', Rule::unique(User::class, 'university_id')->ignore($user?->getKey(), 'user_id')],
            'email' => ['bail', 'required', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')->ignore($user?->getKey(), 'user_id')],
            'role' => ['required', Rule::in(User::ROLES)],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'academic_program' => ['nullable', 'string', 'max:100'],
            'study_level' => ['nullable', 'string', 'max:30'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'password_confirmation' => ['nullable', 'required_with:password'],
            'password' => [
                $creating ? 'required' : 'nullable',
                'required_with:password_confirmation',
                'string',
                'confirmed',
                Password::min(8),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (PasswordLimit::exceeded($value)) {
                        $fail('Use a shorter password. Accented letters, symbols and emoji count as more than one character.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'university_id.alpha_dash' => 'Use only letters, numbers, dashes and underscores.',
            'university_id.unique' => 'Another account already uses this University ID.',
            'email.unique' => 'Another account already uses this email.',
            'phone_number.regex' => 'Enter a valid phone number.',
            'emergency_contact_phone.regex' => 'Enter a valid phone number.',
            'password.confirmed' => 'The passwords do not match.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'full name',
            'university_id' => 'University ID',
            'phone_number' => 'phone number',
            'academic_program' => 'academic programme',
            'study_level' => 'study level',
            'emergency_contact_name' => 'emergency contact name',
            'emergency_contact_phone' => 'emergency contact phone',
        ];
    }

    /** The validated profile fields, without the password confirmation and with blanks stored as NULL. */
    public function profile(): array
    {
        return collect($this->validated())
            ->except(['password', 'password_confirmation'])
            ->map(fn ($value) => $value === '' ? null : $value)
            ->all();
    }

    protected function prepareForValidation(): void
    {
        $normalise = [
            'full_name' => fn (string $value): string => Str::squish($value),
            'university_id' => fn (string $value): string => Str::upper(trim($value)),
            'email' => fn (string $value): string => Str::lower(trim($value)),
        ];

        foreach ($normalise as $field => $normaliser) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => $normaliser($value)]);
            }
        }
    }
}
