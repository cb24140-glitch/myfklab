<?php

namespace Database\Seeders\Module3;

use App\Models\BorrowingRequest;
use App\Models\EquipmentReturn;
use App\Models\User;
use Illuminate\Database\Seeder;

class EquipmentReturnSeeder extends Seeder
{
    public function run(): void
    {
        $request = BorrowingRequest::where('qr_code', 'BRW-DEMO-0001')->firstOrFail();

        EquipmentReturn::firstOrCreate(['request_id' => $request->request_id], [
            'returned_at' => now()->subDay()->setTime(16, 0),     // one day after the expected return date
            'equipment_condition' => 'Minor Damage',
            'return_note' => 'Returned late; one header pin bent.',
            'violation_flagged' => true,
            'returned_to' => User::where('university_id', 'STF0002')->value('user_id'),
        ]);
    }
}
