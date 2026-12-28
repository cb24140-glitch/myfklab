<?php

namespace Database\Seeders\Module4;

use App\Models\BorrowingRequest;
use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\SlotBooking;
use App\Models\User;
use Illuminate\Database\Seeder;

class PenaltySeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('university_id', 'CB24001')->firstOrFail();
        $staff = User::where('university_id', 'STF0002')->firstOrFail();
        $admin = User::where('university_id', 'ADM0001')->firstOrFail();

        // Late return linked to a borrowing request (Module 3)
        $late = PenaltyRule::where('violation_type', 'late_return')->firstOrFail();
        Penalty::firstOrCreate(['qr_code' => 'PEN-DEMO-0001'], [
            'user_id' => $student->user_id,
            'rule_id' => $late->rule_id,
            'request_id' => BorrowingRequest::where('qr_code', 'BRW-DEMO-0001')->value('request_id'),
            'points_assigned' => $late->default_penalty_points,
            'fine_amount' => $late->default_fine_amount,
            'restriction_until' => now()->addDays($late->suspension_days),
            'penalty_status' => 'active',
            'issued_by' => $staff->user_id,
            'payment_due_date' => now()->addDays(14)->toDateString(),
        ]);

        // Damaged equipment linked to a borrowing request
        $damaged = PenaltyRule::where('violation_type', 'damaged_equipment')->firstOrFail();
        Penalty::firstOrCreate(['qr_code' => 'PEN-DEMO-0003'], [
            'user_id' => $student->user_id,
            'rule_id' => $damaged->rule_id,
            'points_assigned' => $damaged->default_penalty_points,
            'fine_amount' => $damaged->default_fine_amount,
            'restriction_until' => now()->addDays($damaged->suspension_days),
            'penalty_status' => 'active',
            'issued_by' => $staff->user_id,
            'payment_due_date' => now()->addDays(14)->toDateString(),
        ]);

        // Overstaying in a lab space linked to a slot booking
        $overstaying = PenaltyRule::where('violation_type', 'overstaying')->firstOrFail();
        Penalty::firstOrCreate(['qr_code' => 'PEN-DEMO-0004'], [
            'user_id' => $student->user_id,
            'rule_id' => $overstaying->rule_id,
            'points_assigned' => $overstaying->default_penalty_points,
            'fine_amount' => $overstaying->default_fine_amount,
            'restriction_until' => now()->addDays($overstaying->suspension_days),
            'penalty_status' => 'active',
            'issued_by' => $staff->user_id,
            'payment_due_date' => now()->subDays(2)->toDateString(),
        ]);

        // No-show linked to a slot booking (Module 2), already waived by the administrator
        $noShow = PenaltyRule::where('violation_type', 'no_show')->firstOrFail();
        Penalty::firstOrCreate(['qr_code' => 'PEN-DEMO-0002'], [
            'user_id' => $student->user_id,
            'rule_id' => $noShow->rule_id,
            'booking_id' => SlotBooking::where('qr_code', 'BKG-DEMO-0002')->value('booking_id'),
            'points_assigned' => $noShow->default_penalty_points,
            'fine_amount' => $noShow->default_fine_amount,
            'penalty_status' => 'waived',
            'issued_by' => $staff->user_id,
            'resolved_by' => $admin->user_id,
            'resolved_at' => now(),
        ]);
    }
}
