<?php

namespace Database\Seeders\Module4;

use App\Models\PenaltyRule;
use Illuminate\Database\Seeder;

/** Violation types as listed in the approved Data Dictionary. */
class PenaltyRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['no_show', 'Booked lab slot not checked in.', 5, 0.00, 3],
            ['late_return', 'Borrowed equipment returned after the expected return date.', 10, 5.00, 7],
            ['damaged_equipment', 'Equipment returned with damage or missing components.', 25, 50.00, 14],
            ['overstaying', 'Student remains in a lab space beyond the approved booking period.', 8, 15.00, 5],
            ['lost_equipment', 'Equipment not returned or reported missing.', 50, 200.00, 30],
        ];

        foreach ($rules as [$type, $description, $points, $fine, $days]) {
            PenaltyRule::updateOrCreate(['violation_type' => $type], [
                'description' => $description,
                'default_penalty_points' => $points,
                'default_fine_amount' => $fine,
                'suspension_days' => $days,
            ]);
        }
    }
}
