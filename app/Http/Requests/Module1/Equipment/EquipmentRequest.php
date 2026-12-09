<?php

namespace App\Http\Requests\Module1\Equipment;

use App\Models\LabVenue;
use App\Models\User;
use App\Services\Module1\EquipmentAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Register or edit equipment (Lab Technical Staff). The QR reference is generated, never typed,
 * and On loan is set only by Module 3 through EquipmentAvailability.
 */
class EquipmentRequest extends FormRequest
{
    public const MAX_UNITS = 25;

    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_LAB_TECHNICAL_STAFF;
    }

    public function rules(): array
    {
        $item = $this->route('equipment');
        $creating = $item === null;
        // An item on loan keeps its status until Module 3 records the return; the controller explains why.
        $onLoan = $item?->equipment_availability_status === EquipmentAvailability::ON_LOAN;

        return [
            'equipment_name' => ['required', 'string', 'max:100'],
            'equipment_specifications' => ['required', 'string', 'max:5000'],
            'equipment_owner' => ['required', 'string', 'max:100'],
            'venue_id' => ['required', 'integer', Rule::exists(LabVenue::class, 'venue_id')],
            'equipment_availability_status' => $onLoan ? ['prohibited'] : ['required', Rule::in(EquipmentAvailability::MANAGED_BY_MODULE1)],
            'units' => $creating ? ['required', 'integer', 'min:1', 'max:'.self::MAX_UNITS] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'venue_id.required' => 'Choose the lab that holds this equipment.',
            'venue_id.exists' => 'Choose one of the listed labs.',
            'equipment_availability_status.in' => 'Choose one of the listed statuses.',
            'equipment_availability_status.prohibited' => 'This item went on loan while you were editing it. Its availability changes when it is returned.',
            'units.max' => 'Register up to '.self::MAX_UNITS.' identical units at a time.',
        ];
    }

    public function attributes(): array
    {
        return [
            'equipment_name' => 'equipment name',
            'equipment_specifications' => 'specifications',
            'equipment_owner' => 'owner',
            'venue_id' => 'lab',
            'equipment_availability_status' => 'availability',
            'units' => 'number of units',
        ];
    }

    /** The fields stored on each Equipment row. */
    public function equipment(): array
    {
        return collect($this->validated())->except('units')->all();
    }

    protected function prepareForValidation(): void
    {
        foreach (['equipment_name', 'equipment_owner'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => Str::squish($value)]);
            }
        }

        if (is_string($value = $this->input('equipment_specifications'))) {
            $this->merge(['equipment_specifications' => trim($value)]);
        }
    }
}
