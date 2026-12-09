<?php

namespace Tests\Feature\Workspace;

use App\Models\BorrowingVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What each role's dashboard says, from real records: no placeholder figures. */
class DashboardContentTest extends TestCase
{
    use RefreshDatabase;

    private function submission(User $student, string $status, array $overrides = []): BorrowingVerification
    {
        return BorrowingVerification::create([
            'user_id' => $student->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b',
            'verification_status' => $status, 'submitted_at' => now()->subDays(2),
            'reviewed_at' => $status === BorrowingVerification::STATUS_PENDING ? null : now()->subDay(),
            ...$overrides,
        ]);
    }

    public function test_the_student_dashboard_answers_whether_the_student_can_borrow(): void
    {
        $reviewer = User::factory()->staff()->create(['full_name' => 'Faizal Hamdan']);
        $student = User::factory()->create(['full_name' => 'Danial Haikal bin Rosli', 'phone_number' => null, 'emergency_contact_name' => null, 'emergency_contact_phone' => null]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertSee('Welcome back, Danial Haikal.')
            ->assertSee('Danial Haikal bin Rosli')
            ->assertSee('Submit your documents to start borrowing.')
            ->assertSee('Complete in My profile')
            ->assertSee('Not added');

        $this->submission($student, BorrowingVerification::STATUS_REJECTED, ['reviewed_by' => $reviewer->user_id, 'review_remarks' => 'The enrolment slip is from last semester.', 'submitted_at' => now()->subDays(9)]);
        $this->get(route('student.dashboard'))
            ->assertSee('Your documents need to be submitted again.')
            ->assertSee('The enrolment slip is from last semester.')
            ->assertSee('Submit new documents');

        $this->submission($student, BorrowingVerification::STATUS_PENDING);
        $this->get(route('student.dashboard'))
            ->assertSee('Your documents are with Lab Technical Staff.')
            ->assertSee('Earlier submissions')
            ->assertSeeText('Progress 1 of 3');

        BorrowingVerification::where('verification_status', BorrowingVerification::STATUS_PENDING)
            ->update(['verification_status' => BorrowingVerification::STATUS_APPROVED, 'reviewed_by' => $reviewer->user_id, 'reviewed_at' => now()]);
        $this->get(route('student.dashboard'))
            ->assertSee('You can borrow lab equipment.')
            ->assertSee('by Faizal Hamdan')
            ->assertSeeText('Progress 3 of 3');
    }

    public function test_the_staff_dashboard_leads_with_the_queue_and_flags_long_waits(): void
    {
        $staff = User::factory()->staff()->create();
        $this->submission(User::factory()->create(['full_name' => 'Waited Five Days']), BorrowingVerification::STATUS_PENDING, ['submitted_at' => now()->subDays(5)]);
        $this->submission(User::factory()->create(['full_name' => 'Submitted Today']), BorrowingVerification::STATUS_PENDING, ['submitted_at' => now()->subHours(3)]);

        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Lab operations')
            ->assertSee('2 verifications are waiting for your review. 1 has waited more than 3 days.')
            ->assertSeeInOrder(['Waiting for review', 'Waited over 3 days', 'Review queue', 'Waited Five Days', 'Submitted Today', 'Latest registrations', 'Equipment availability', 'Registrations by staff member'])
            ->assertSee('5 days')
            ->assertSee(', over 3 days', false)
            ->assertSee(route('m1.verifications.index'));
    }

    public function test_the_admin_dashboard_shows_the_account_composition_and_pending_decisions(): void
    {
        $admin = User::factory()->administrator()->create();
        User::factory()->count(3)->create();
        User::factory()->count(2)->pending()->create();
        User::factory()->create(['account_status' => User::STATUS_REJECTED]);
        User::factory()->staff()->create();
        tap(User::factory()->create())->delete();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Accounts overview')
            ->assertSee('2 accounts are waiting for your approval.')
            ->assertSee('8 accounts across all roles')
            ->assertSeeInOrder(['All accounts by status', 'Awaiting your decision', 'Shortcuts', 'Accounts by role', 'Recent decisions'])
            ->assertSeeInOrder(['All accounts by status', '5', 'Approved', '2', 'Pending', '1', 'Not approved'])
            ->assertSeeInOrder(['Accounts by role', 'Student', '6', '3', 'approved', '2', 'pending', '1', 'not approved', 'All roles', '8'])
            ->assertSee(route('m1.users.index', ['status' => User::STATUS_PENDING]), false)
            ->assertSee(route('m1.users.create'), false);
    }
}
