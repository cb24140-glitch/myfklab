<?php

namespace Database\Seeders\Module1;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demonstration accounts. Passwords are hashed by the User model's 'hashed' cast.
 * Demo password for every account: Password123!
 */
class UserSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Password123!';

    public function run(): void
    {
        $admin = $this->account([
            'university_id' => 'ADM0001',
            'full_name' => 'Nur Aisyah binti Rahman',
            'email' => 'admin@umpsa.edu.my',
            'role' => User::ROLE_SYSTEM_ADMINISTRATOR,
            'phone_number' => '09-4245000',
            'account_status' => User::STATUS_APPROVED,
        ]);

        $this->account([
            'university_id' => 'STF0001',
            'full_name' => 'Mohd Faizal bin Ismail',
            'email' => 'faizal.staff@umpsa.edu.my',
            'role' => User::ROLE_LAB_TECHNICAL_STAFF,
            'phone_number' => '012-3456789',
            'account_status' => User::STATUS_APPROVED,
            'verified_by' => $admin->user_id,
            'verified_at' => now(),
        ]);

        $this->account([
            'university_id' => 'STF0002',
            'full_name' => 'Siti Hajar binti Osman',
            'email' => 'hajar.staff@umpsa.edu.my',
            'role' => User::ROLE_LAB_TECHNICAL_STAFF,
            'phone_number' => '013-2233445',
            'account_status' => User::STATUS_APPROVED,
            'verified_by' => $admin->user_id,
            'verified_at' => now(),
        ]);

        $students = [
            ['CB24001', 'Ahmad Danial bin Zulkifli', 'danial@adab.umpsa.edu.my', 'Bachelor of Computer Science (Software Engineering)', 'Year 2', User::STATUS_APPROVED],
            ['CB24002', 'Lee Mei Ling', 'meiling@adab.umpsa.edu.my', 'Bachelor of Computer Science (Computer Systems & Networking)', 'Year 3', User::STATUS_APPROVED],
            ['CB24003', 'Muhammad Haziq bin Rosli', 'haziq@adab.umpsa.edu.my', 'Bachelor of Computer Science (Software Engineering)', 'Year 1', User::STATUS_PENDING],
            ['CB24004', 'Priya a/p Subramaniam', 'priya@adab.umpsa.edu.my', 'Bachelor of Computer Science (Graphics & Multimedia Technology)', 'Year 2', User::STATUS_REJECTED],
        ];

        foreach ($students as [$id, $name, $email, $program, $level, $status]) {
            $this->account([
                'university_id' => $id,
                'full_name' => $name,
                'email' => $email,
                'role' => User::ROLE_STUDENT,
                'phone_number' => '011-'.substr($id, -4).'1234',
                'academic_program' => $program,
                'study_level' => $level,
                'emergency_contact_name' => 'Parent of '.strtok($name, ' '),
                'emergency_contact_phone' => '019-8'.substr($id, -4).'77',
                'account_status' => $status,
                'verified_by' => $status === User::STATUS_PENDING ? null : $admin->user_id,
                'verified_at' => $status === User::STATUS_PENDING ? null : now(),
            ]);
        }
    }

    private function account(array $attributes): User
    {
        return User::updateOrCreate(
            ['email' => $attributes['email']],
            $attributes + ['password' => self::DEMO_PASSWORD],
        );
    }
}
