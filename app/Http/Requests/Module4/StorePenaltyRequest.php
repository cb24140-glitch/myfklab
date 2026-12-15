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
        $studentId = $this->input('user_id');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('User', 'user_id')
                    ->where(fn ($query) => $query->where('role', User::ROLE_STUDENT)),
            ],
            'rule_id' => ['required', 'integer', 'exists:PenaltyRules,rule_id'],
            'booking_id' => [
                'nullable',
                'integer',
                Rule::exists('SlotBooking', 'booking_id')
                    ->where(fn ($query) => $query->where('user_id', $studentId)),
            ],
            'request_id' => [
                'nullable',
                'integer',
                Rule::exists('BorrowingRequest', 'request_id')
                    ->where(fn ($query) => $query->where('user_id', $studentId)),
            ],
            'points_assigned' => ['nullable', 'integer', 'min:0'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'restriction_until' => ['nullable', 'date'],
            'payment_due_date' => ['nullable', 'date'],
            'qr_code' => ['nullable', 'string', 'max:255'],
        ];
    }
}
