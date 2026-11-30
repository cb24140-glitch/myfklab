<?php

namespace Database\Seeders\Module2;

use App\Models\LabVenue;
use Illuminate\Database\Seeder;

class LabVenueSeeder extends Seeder
{
    public function run(): void
    {
        $venues = [
            ['Networking Lab', 'Teaching Lab', 'Block A, Level 2, FK', 30, 'Open', 'Cisco routers and switches for networking courses.'],
            ['Software Engineering Lab', 'Teaching Lab', 'Block B, Level 1, FK', 40, 'Open', null],
            ['IoT Project Lab', 'Project Lab', 'Block A, Level 3, FK', 20, 'Maintenance', 'Microcontroller and sensor kits for final-year projects.'],
        ];

        foreach ($venues as [$name, $type, $location, $capacity, $status, $description]) {
            LabVenue::updateOrCreate(['venue_name' => $name], [
                'venue_type' => $type,
                'venue_location' => $location,
                'venue_capacity' => $capacity,
                'venue_status' => $status,
                'venue_description' => $description,
            ]);
        }
    }
}
