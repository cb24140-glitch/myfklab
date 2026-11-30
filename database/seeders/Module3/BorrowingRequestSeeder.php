<?php

namespace Database\Seeders\Module3;

use App\Models\BorrowingRequest;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Seeder;

class BorrowingRequestSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('university_id', 'CB24001')->firstOrFail();
        $staff = User::where('university_id', 'STF0001')->firstOrFail();

        BorrowingRequest::firstOrCreate(['qr_code' => 'BRW-DEMO-0001'], [
            'request_date' => now()->subDays(8)->toDateString(),
            'pickup_at' => now()->subDays(7)->setTime(9, 30),
            'expected_return_at' => now()->subDays(2)->toDateString(),
            'request_status' => 'Returned',
            'user_id' => $student->user_id,
            'issued_by' => $staff->user_id,
            'equipment_id' => Equipment::where('equipment_QrCode', 'EQ-0001')->value('equipment_id'),
        ]);

        BorrowingRequest::firstOrCreate(['qr_code' => 'BRW-DEMO-0002'], [
            'request_date' => now()->toDateString(),
            'expected_return_at' => now()->addDays(5)->toDateString(),
            'request_status' => 'Pending',
            'user_id' => $student->user_id,
            'equipment_id' => Equipment::where('equipment_QrCode', 'EQ-0002')->value('equipment_id'),
        ]);
    }
}
