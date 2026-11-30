<?php

namespace Database\Seeders\Module2;

use App\Models\LabSpace;
use App\Models\SlotBooking;
use App\Models\User;
use Illuminate\Database\Seeder;

class SlotBookingSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('university_id', 'CB24001')->firstOrFail();
        $space = LabSpace::whereHas('venue', fn ($q) => $q->where('venue_name', 'Networking Lab'))
            ->where('space_number', 'WS-01')->firstOrFail();

        SlotBooking::firstOrCreate(['qr_code' => 'BKG-DEMO-0001'], [
            'booking_date' => now()->subDays(3)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'booking_status' => 'Completed',
            'checkedin_at' => now()->subDays(3)->setTime(10, 5),
            'checkedout_at' => now()->subDays(3)->setTime(11, 55),
            'purpose' => 'FYP testing',
            'user_id' => $student->user_id,
            'space_id' => $space->space_id,
        ]);

        SlotBooking::firstOrCreate(['qr_code' => 'BKG-DEMO-0002'], [
            'booking_date' => now()->subDay()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'booking_status' => 'Confirmed',          // never checked in: basis for the no-show penalty demo
            'purpose' => 'Network lab assignment',
            'user_id' => $student->user_id,
            'space_id' => $space->space_id,
        ]);
    }
}
