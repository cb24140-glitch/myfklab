<?php

namespace App\Http\Requests\Module4;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenaltyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user->role, [
            User::ROLE_LAB_TECHNICAL_STAFF,
            User::ROLE_SYSTEM_ADMINISTRATOR,
        ], true);
    }

    public function rules(): array
    {
        $submittedStudentId = $this->input('user_id');
        $studentId = is_scalar($submittedStudentId) ? $submittedStudentId : null;

        return [
            'user_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('User', 'user_id')
                    ->where(fn ($query) => $query->where('role', User::ROLE_STUDENT)),
            ],
            'rule_id' => ['bail', 'required', 'integer', 'exists:PenaltyRules,rule_id'],
            'booking_id' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists('SlotBooking', 'booking_id')
                    ->where(fn ($query) => $query->where('user_id', $studentId)),
                'prohibits:request_id',
            ],
            'request_id' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists('BorrowingRequest', 'request_id')
                    ->where(fn ($query) => $query->where('user_id', $studentId)),
                'prohibits:booking_id',
            ],
            'points_assigned' => ['nullable', 'integer', 'min:0'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'restriction_until' => ['nullable', 'date'],
            'payment_due_date' => ['nullable', 'date'],
            'qr_code' => ['nullable', 'string', 'max:255'],
        ];
    }
}
