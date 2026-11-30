<?php

namespace Database\Seeders\Module2;

use App\Models\LabSpace;
use App\Models\LabVenue;
use Illuminate\Database\Seeder;

class LabSpaceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LabVenue::orderBy('venue_id')->get() as $venue) {
            for ($n = 1; $n <= 3; $n++) {
                LabSpace::firstOrCreate(
                    ['venue_id' => $venue->venue_id, 'space_number' => sprintf('WS-%02d', $n)],
                    [
                        'space_type' => $n === 3 ? 'Project Area' : 'Workstation',
                        'space_status' => $venue->venue_status === 'Maintenance' ? 'Closed' : 'Available',
                    ],
                );
            }
        }
    }
}
