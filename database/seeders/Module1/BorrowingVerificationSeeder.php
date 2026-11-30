<?php

namespace Database\Seeders\Module1;

use App\Models\BorrowingVerification;
use App\Models\User;
use Illuminate\Database\Seeder;

class BorrowingVerificationSeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::where('university_id', 'STF0001')->firstOrFail();
        $danial = User::where('university_id', 'CB24001')->firstOrFail();
        $meiling = User::where('university_id', 'CB24002')->firstOrFail();

        BorrowingVerification::firstOrCreate(
            ['user_id' => $danial->user_id, 'student_id_document' => 'verifications/CB24001/student-id.pdf'],
            [
                'course_enrollment_document' => 'verifications/CB24001/enrolment.pdf',
                'verification_status' => BorrowingVerification::STATUS_APPROVED,
                'reviewed_by' => $staff->user_id,
                'review_remarks' => 'Documents valid for the current semester.',
                'submitted_at' => now()->subDays(10),
                'reviewed_at' => now()->subDays(9),
            ],
        );

        BorrowingVerification::firstOrCreate(
            ['user_id' => $meiling->user_id, 'student_id_document' => 'verifications/CB24002/student-id.jpg'],
            [
                'course_enrollment_document' => 'verifications/CB24002/enrolment.pdf',
                'verification_status' => BorrowingVerification::STATUS_PENDING,
                'submitted_at' => now()->subDay(),
            ],
        );
    }
}
