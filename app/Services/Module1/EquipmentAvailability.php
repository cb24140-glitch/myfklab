<?php

namespace App\Services\Module1;

use App\Models\Equipment;
use Illuminate\Validation\ValidationException;

/**
 * Availability values for Equipment.equipment_availability_status, which the approved schema
 * keeps as free text (VARCHAR(30), DATABASE_SCHEMA.md note 7). These constants are the agreed
 * vocabulary, and the methods below are the only sanctioned way for Module 3 to change it.
 *
 * Module 1 (staff equipment forms) sets Available, Under maintenance and Unavailable.
 * Module 3 (borrowing) moves an Available item to On loan at checkout and back to Available on return.
 */
final class EquipmentAvailability
{
    public const AVAILABLE = 'Available';
    public const ON_LOAN = 'On loan';
    public const UNDER_MAINTENANCE = 'Under maintenance';
    public const UNAVAILABLE = 'Unavailable';

    public const ALL = [self::AVAILABLE, self::ON_LOAN, self::UNDER_MAINTENANCE, self::UNAVAILABLE];

    /** The values Module 1 staff may choose on the equipment form. */
    public const MANAGED_BY_MODULE1 = [self::AVAILABLE, self::UNDER_MAINTENANCE, self::UNAVAILABLE];

    public function isBorrowable(Equipment $equipment): bool
    {
        return ! $equipment->trashed() && $equipment->equipment_availability_status === self::AVAILABLE;
    }

    /** Module 3 checkout: Available becomes On loan. */
    public function markOnLoan(Equipment $equipment): void
    {
        $this->transition($equipment, from: self::AVAILABLE, to: self::ON_LOAN);
    }

    /** Module 3 return: On loan becomes Available. */
    public function markReturned(Equipment $equipment): void
    {
        $this->transition($equipment, from: self::ON_LOAN, to: self::AVAILABLE);
    }

    private function transition(Equipment $equipment, string $from, string $to): void
    {
        $updated = Equipment::whereKey($equipment->getKey())
            ->where('equipment_availability_status', $from)
            ->update(['equipment_availability_status' => $to]);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'equipment' => "This item is not {$from} and cannot be marked {$to}.",
            ]);
        }

        $equipment->equipment_availability_status = $to;
        $equipment->syncOriginalAttribute('equipment_availability_status');
    }
}
