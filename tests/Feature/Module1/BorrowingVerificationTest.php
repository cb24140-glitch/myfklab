<?php

namespace Tests\Feature\Module1;

use App\Models\BorrowingVerification;
use App\Models\User;
use App\Services\Module1\BorrowingEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BorrowingVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function documents(): array
    {
        return [
            'student_id_document' => UploadedFile::fake()->create('student-id.pdf', 200, 'application/pdf'),
            'course_enrollment_document' => UploadedFile::fake()->create('enrolment.pdf', 200, 'application/pdf'),
        ];
    }

    private function submitAs(User $student): BorrowingVerification
    {
        $this->actingAs($student)->post(route('m1.verification.store'), $this->documents())->assertSessionHasNoErrors();

        return BorrowingVerification::where('user_id', $student->user_id)->latest('verification_id')->firstOrFail();
    }

    public function test_a_student_submits_documents_that_are_stored_privately(): void
    {
        $student = User::factory()->create();

        $verification = $this->submitAs($student);

        $this->assertSame(BorrowingVerification::STATUS_PENDING, $verification->verification_status);
        $this->assertNotNull($verification->submitted_at);
        Storage::disk('local')->assertExists($verification->student_id_document);
        Storage::disk('local')->assertExists($verification->course_enrollment_document);
        $this->assertStringStartsWith('verifications/'.$student->user_id.'/', $verification->student_id_document);
    }

    public function test_only_pdf_and_images_up_to_five_megabytes_are_accepted(): void
    {
        $this->actingAs(User::factory()->create())->post(route('m1.verification.store'), [
            'student_id_document' => UploadedFile::fake()->create('script.html', 10, 'text/html'),
            'course_enrollment_document' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors(['student_id_document', 'course_enrollment_document']);

        $this->assertSame(0, BorrowingVerification::count());
    }

    public function test_a_student_cannot_resubmit_while_pending_but_can_after_rejection(): void
    {
        $student = User::factory()->create();
        $verification = $this->submitAs($student);

        $this->post(route('m1.verification.store'), $this->documents())->assertSessionHasErrors('form');

        $verification->forceFill(['verification_status' => BorrowingVerification::STATUS_REJECTED, 'reviewed_at' => now()])->save();

        $this->submitAs($student);
        $this->assertSame(2, BorrowingVerification::where('user_id', $student->user_id)->count());
    }

    public function test_staff_approve_and_reject_with_the_reviewer_recorded(): void
    {
        $staff = User::factory()->staff()->create();
        $approved = $this->submitAs(User::factory()->create());
        $rejected = $this->submitAs(User::factory()->create());

        $this->actingAs($staff)->post(route('m1.verifications.reject', $rejected), [])->assertSessionHasErrors('review_remarks');

        $this->post(route('m1.verifications.approve', $approved))->assertRedirect();
        $this->post(route('m1.verifications.reject', $rejected), ['review_remarks' => 'The enrolment slip is from last semester.'])->assertRedirect();

        $approved->refresh();
        $rejected->refresh();
        $this->assertSame(BorrowingVerification::STATUS_APPROVED, $approved->verification_status);
        $this->assertSame($staff->user_id, $approved->reviewed_by);
        $this->assertNotNull($approved->reviewed_at);
        $this->assertSame(BorrowingVerification::STATUS_REJECTED, $rejected->verification_status);
        $this->assertSame('The enrolment slip is from last semester.', $rejected->review_remarks);
    }

    public function test_a_reviewed_submission_cannot_be_reviewed_again(): void
    {
        $staff = User::factory()->staff()->create();
        $verification = $this->submitAs(User::factory()->create());

        $this->actingAs($staff)->post(route('m1.verifications.approve', $verification));
        $this->post(route('m1.verifications.reject', $verification), ['review_remarks' => 'Too late'])->assertSessionHasErrors('form');

        $this->assertSame(BorrowingVerification::STATUS_APPROVED, $verification->fresh()->verification_status);
    }

    public function test_documents_are_only_available_to_their_owner_and_lab_staff(): void
    {
        $owner = User::factory()->create();
        $verification = $this->submitAs($owner);
        $route = fn (string $name) => route($name, [$verification, 'student_id_document']);

        $this->actingAs($owner)->get($route('m1.verification.document'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(User::factory()->create())->get($route('m1.verification.document'))->assertNotFound();
        $this->actingAs(User::factory()->staff()->create())->get($route('m1.verifications.document'))->assertOk();
        $this->actingAs(User::factory()->administrator()->create())->get($route('m1.verifications.document'))->assertForbidden();
        $this->actingAs($owner)->get($route('m1.verifications.document'))->assertForbidden();
    }

    public function test_only_lab_staff_review_and_only_students_submit(): void
    {
        $verification = $this->submitAs(User::factory()->create());

        $this->actingAs(User::factory()->create())->post(route('m1.verifications.approve', $verification))->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create())->get(route('m1.verifications.index'))->assertForbidden();
        $this->actingAs(User::factory()->staff()->create())->post(route('m1.verification.store'), $this->documents())->assertForbidden();
    }

    public function test_eligibility_follows_the_latest_verification_and_is_separate_from_account_approval(): void
    {
        $eligibility = app(BorrowingEligibility::class);
        $student = User::factory()->create();

        $this->assertSame(BorrowingEligibility::NOT_SUBMITTED, $eligibility->status($student));

        $verification = $this->submitAs($student);
        $this->assertSame(BorrowingEligibility::PENDING, $eligibility->status($student));
        $this->assertFalse($eligibility->canBorrow($student));

        // An approved account with a pending verification still uses the workspace (and Module 2).
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk();

        $verification->forceFill(['verification_status' => BorrowingVerification::STATUS_APPROVED, 'reviewed_at' => now()])->save();
        $this->assertTrue($eligibility->canBorrow($student));

        $this->assertSame(BorrowingEligibility::NOT_A_STUDENT, $eligibility->status(User::factory()->staff()->create()));
        $student->forceFill(['account_status' => User::STATUS_REJECTED])->save();
        $this->assertSame(BorrowingEligibility::ACCOUNT_NOT_APPROVED, $eligibility->status($student));
    }

    public function test_the_queue_leaves_out_submissions_from_deleted_or_rejected_students(): void
    {
        $deleted = User::factory()->create(['full_name' => 'Deleted Student']);
        $rejected = User::factory()->create(['full_name' => 'Rejected Student']);
        $active = User::factory()->create(['full_name' => 'Active Student']);
        foreach ([$deleted, $rejected, $active] as $student) {
            BorrowingVerification::create(['user_id' => $student->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b', 'verification_status' => 'Pending', 'submitted_at' => now()]);
        }
        $deleted->delete();
        $rejected->forceFill(['account_status' => User::STATUS_REJECTED])->save();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('m1.verifications.index'))
            ->assertSee('Active Student')
            ->assertDontSee('Deleted Student')
            ->assertDontSee('Rejected Student');

        $this->get(route('staff.dashboard'))->assertSee('1 verification is waiting for review');
    }

    public function test_the_review_queue_lists_pending_submissions_oldest_first(): void
    {
        $older = User::factory()->create(['full_name' => 'Older Student']);
        $newer = User::factory()->create(['full_name' => 'Newer Student']);
        BorrowingVerification::create(['user_id' => $newer->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b', 'verification_status' => 'Pending', 'submitted_at' => now()]);
        BorrowingVerification::create(['user_id' => $older->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b', 'verification_status' => 'Pending', 'submitted_at' => now()->subDay()]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('m1.verifications.index'))
            ->assertOk()
            ->assertSeeInOrder(['Older Student', 'Newer Student']);
    }
}
