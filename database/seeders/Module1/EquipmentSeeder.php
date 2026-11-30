<?php

namespace Database\Seeders\Module1;

use App\Models\Equipment;
use App\Models\LabVenue;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * equipment_availability_status is VARCHAR(30) with no approved value list;
 * the demo data uses 'Available' / 'Unavailable'.
 */
class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::where('university_id', 'STF0001')->firstOrFail();
        $venues = LabVenue::pluck('venue_id', 'venue_name');

        $items = [
            ['EQ-0001', 'Arduino Uno R3', 'ATmega328P, 14 digital I/O, USB-B', 'Faculty of Computing', 'IoT Project Lab', 'Available'],
            ['EQ-0002', 'Raspberry Pi 4 Model B', '4 GB RAM, Wi-Fi, Bluetooth 5.0', 'Faculty of Computing', 'IoT Project Lab', 'Available'],
            ['EQ-0003', 'Cisco Catalyst 2960 Switch', '24-port Fast Ethernet, managed', 'Networking Lab', 'Networking Lab', 'Unavailable'],
            ['EQ-0004', 'Logitech C920 Webcam', '1080p, USB', 'Faculty of Computing', 'Software Engineering Lab', 'Available'],
        ];

        foreach ($items as [$code, $name, $specs, $owner, $venue, $status]) {
            Equipment::withTrashed()->updateOrCreate(['equipment_QrCode' => $code], [
                'equipment_name' => $name,
                'equipment_specifications' => $specs,
                'equipment_owner' => $owner,
                'venue_id' => $venues[$venue],
                'equipment_availability_status' => $status,
                'registered_by' => $staff->user_id,
            ]);
        }
    }
}
