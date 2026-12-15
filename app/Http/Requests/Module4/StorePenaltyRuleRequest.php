<?php

namespace App\Http\Requests\Module4;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StorePenaltyRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === User::ROLE_SYSTEM_ADMINISTRATOR;
    }

    public function rules(): array
    {
        return [
            'violation_type' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_penalty_points' => ['required', 'integer', 'min:0'],
            'default_fine_amount' => ['required', 'numeric', 'min:0'],
            'suspension_days' => ['required', 'integer', 'min:0'],
        ];
    }
}