<?php

namespace App\Http\Requests\Module1\Profile;

use App\Models\User;
use App\Services\Module1\ProfilePhotos;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A person's own profile details, optionally with a new photo saved in the same change.
 *
 * Identity fields (name, University ID, email, role, status) are not accepted here at all; a System
 * Administrator changes them in User management. Academic information belongs to students only:
 * for Lab Technical Staff and System Administrators the request is rejected if it contains it,
 * whatever the form showed.
 */
class UpdateProfileRequest extends FormRequest
{
    public const ACADEMIC_FIELDS = ['academic_program', 'study_level'];

    protected $errorBag = 'details';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $phone = ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'];

        $academic = $this->isStudent()
            ? [
                'academic_program' => ['nullable', 'string', 'max:100'],
                'study_level' => ['nullable', 'string', 'max:30'],
            ]
            : array_fill_keys(self::ACADEMIC_FIELDS, ['missing']);

        return [
            'phone_number' => $phone,
            ...$academic,
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => $phone,
            'photo' => ['nullable', ...ProfilePhotos::RULES],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.regex' => 'Enter a valid phone number.',
            'emergency_contact_phone.regex' => 'Enter a valid phone number.',
            'academic_program.missing' => 'Only students can change academic information.',
            'study_level.missing' => 'Only students can change academic information.',
            ...ProfilePhotos::MESSAGES,
        ];
    }

    /**
     * The validated profile attributes to save, with empty strings stored as NULL.
     *
     * @return array<string, string|null>
     */
    public function details(): array
    {
        $fields = ['phone_number', 'emergency_contact_name', 'emergency_contact_phone'];

        if ($this->isStudent()) {
            $fields = [...$fields, ...self::ACADEMIC_FIELDS];
        }

        return collect($this->safe()->only($fields))
            ->map(fn ($value) => $value === '' ? null : $value)
            ->all();
    }

    private function isStudent(): bool
    {
        return $this->user()?->role === User::ROLE_STUDENT;
    }
}
