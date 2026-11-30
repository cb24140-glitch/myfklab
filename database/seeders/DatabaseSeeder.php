<?php

namespace Database\Seeders;

use Database\Seeders\Module1\BorrowingVerificationSeeder;
use Database\Seeders\Module1\EquipmentSeeder;
use Database\Seeders\Module1\UserSeeder;
use Database\Seeders\Module2\LabSpaceSeeder;
use Database\Seeders\Module2\LabVenueSeeder;
use Database\Seeders\Module2\SlotBookingSeeder;
use Database\Seeders\Module3\BorrowingRequestSeeder;
use Database\Seeders\Module3\EquipmentReturnSeeder;
use Database\Seeders\Module4\PenaltyRuleSeeder;
use Database\Seeders\Module4\PenaltySeeder;
use Illuminate\Database\Seeder;

/**
 * Demonstration data for the approved MyFKLab schema.
 * Order follows foreign-key dependencies. Every seeder is idempotent (safe to re-run).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,              // Module 1
            LabVenueSeeder::class,          // Module 2 (needed by Equipment)
            LabSpaceSeeder::class,          // Module 2
            EquipmentSeeder::class,         // Module 1
            BorrowingVerificationSeeder::class, // Module 1
            SlotBookingSeeder::class,       // Module 2
            BorrowingRequestSeeder::class,  // Module 3
            EquipmentReturnSeeder::class,   // Module 3
            PenaltyRuleSeeder::class,       // Module 4
            PenaltySeeder::class,           // Module 4
        ]);
    }
}
