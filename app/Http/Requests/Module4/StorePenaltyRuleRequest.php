<?php

namespace App\Http\Requests\Module4;

use App\Models\PenaltyRule;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenaltyRuleRequest extends FormRequest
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
            'violation_type' => [
                'required',
                'string',
                'max:50',
                Rule::unique(PenaltyRule::class, 'violation_type')->ignore($this->route('rule')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_penalty_points' => ['required', 'integer', 'min:0'],
            'default_fine_amount' => ['required', 'numeric', 'min:0'],
            'suspension_days' => ['required', 'integer', 'min:0'],
        ];
    }
}