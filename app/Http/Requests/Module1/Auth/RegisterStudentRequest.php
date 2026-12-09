<?php

namespace App\Http\Requests\Module1\Auth;

use App\Models\User;
use App\Support\PasswordLimit;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only these fields are accepted from the public form. Role and account status are never
     * read from the request; the controller sets them.
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'university_id' => ['bail', 'required', 'string', 'max:20', 'alpha_dash:ascii', Rule::unique(User::class, 'university_id')],
            'email' => ['bail', 'required', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'academic_program' => ['nullable', 'string', 'max:100'],
            'study_level' => ['nullable', 'string', 'max:30'],
            'password' => [
                'required',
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
            'full_name.required' => 'Enter your full name.',
            'university_id.required' => 'Enter your University ID.',
            'university_id.alpha_dash' => 'Use only letters, numbers, dashes and underscores.',
            'university_id.unique' => 'An account with this University ID already exists.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'An account with this email already exists.',
            'phone_number.regex' => 'Enter a valid phone number.',
            'password.required' => 'Create a password.',
            'password.confirmed' => 'The passwords do not match.',
            'password.min' => 'Use at least 8 characters.',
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
        ];
    }

    protected function prepareForValidation(): void
    {
        // Only strings are normalised; anything else (such as an array) is left for the rules to reject.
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
