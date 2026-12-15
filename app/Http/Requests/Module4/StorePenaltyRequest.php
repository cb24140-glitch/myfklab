<?php

namespace App\Http\Requests\Module4;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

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
        return [
            'user_id' => ['required', 'integer', 'exists:Users,user_id'],
            'rule_id' => ['required', 'integer', 'exists:PenaltyRules,rule_id'],
            'booking_id' => ['nullable', 'integer'],
            'request_id' => ['nullable', 'integer'],
            'points_assigned' => ['nullable', 'integer', 'min:0'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'restriction_until' => ['nullable', 'date'],
            'payment_due_date' => ['nullable', 'date'],
            'qr_code' => ['nullable', 'string', 'max:255'],
        ];
    }
}