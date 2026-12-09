<?php

namespace App\Services\Module1;

use App\Models\BorrowingVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Borrowing verification workflow (Module 1). Documents live on the private "local" disk and are
 * only ever streamed through an authorised controller, never from a public URL.
 * Each submission is its own row, so the history of submissions and reviews is kept.
 */
final class VerificationSubmissions
{
    public const DISK = 'local';

    public const DOCUMENTS = [
        'student_id_document' => 'Student ID card',
        'course_enrollment_document' => 'Course enrolment slip',
    ];

    public function __construct(private readonly BorrowingEligibility $eligibility) {}

    /**
     * Pending submissions that still need a decision: only from accounts that exist (not deleted),
     * are approved and are still Student accounts. The review queue, its Pending count, the staff
     * dashboard and the staff notification all use this, and review() enforces the same rule.
     */
    public static function awaitingReview(): Builder
    {
        return BorrowingVerification::query()
            ->where('verification_status', BorrowingVerification::STATUS_PENDING)
            ->whereHas('student', fn (Builder $student) => $student
                ->where('role', User::ROLE_STUDENT)
                ->where('account_status', User::STATUS_APPROVED));
    }

    /**
     * Why a submission's student cannot be reviewed now, or null when they can. The submission
     * stays in the history either way; only a new decision is refused.
     */
    public static function reviewBlocker(?User $student): ?string
    {
        return match (true) {
            $student === null, $student->trashed() => "The student's account has been deleted.",
            $student->role !== User::ROLE_STUDENT => 'The account is no longer a Student account.',
            $student->account_status !== User::STATUS_APPROVED => "The student's account is not approved.",
            default => null,
        };
    }

    /**
     * Submissions per status, counted the way each status tab lists them: Pending counts only the
     * submissions awaiting review; Approved and Not approved count every decided submission.
     *
     * @return Collection<string, int>
     */
    public static function statusCounts(): Collection
    {
        $decided = BorrowingVerification::query()
            ->where('verification_status', '!=', BorrowingVerification::STATUS_PENDING)
            ->selectRaw('verification_status, count(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        return collect(BorrowingVerification::STATUSES)->mapWithKeys(fn (string $status): array => [
            $status => $status === BorrowingVerification::STATUS_PENDING ? self::awaitingReview()->count() : (int) ($decided[$status] ?? 0),
        ]);
    }

    /**
     * A student may submit when they have never submitted, or when their latest submission was
     * rejected. A pending submission must be reviewed first, and an approved one is final.
     */
    public function canSubmit(User $student): bool
    {
        if ($student->role !== User::ROLE_STUDENT) {
            return false;
        }

        $latest = $this->eligibility->latest($student);

        return $latest === null || $latest->verification_status === BorrowingVerification::STATUS_REJECTED;
    }

    public function submit(User $student, UploadedFile $studentId, UploadedFile $enrolment): BorrowingVerification
    {
        $paths = [];

        try {
            return DB::transaction(function () use ($student, $studentId, $enrolment, &$paths) {
                // The student's row is locked so a double-clicked submit cannot create two pending
                // submissions, and the locked (current) row is what is checked.
                $current = User::withTrashed()->whereKey($student->getKey())->lockForUpdate()->first();

                if (self::reviewBlocker($current) !== null) {
                    throw ValidationException::withMessages(['form' => 'Your account cannot submit documents right now. Contact a System Administrator.']);
                }

                if (! $this->canSubmit($current)) {
                    throw ValidationException::withMessages(['form' => 'You cannot submit new documents while a submission is waiting for review or after approval.']);
                }

                $folder = 'verifications/'.$current->getKey();
                foreach (['student_id_document' => $studentId, 'course_enrollment_document' => $enrolment] as $field => $file) {
                    $paths[$field] = $file->store($folder, self::DISK)
                        ?: throw new \RuntimeException('A verification document could not be written to storage.');
                }

                return BorrowingVerification::create([
                    'user_id' => $current->getKey(),
                    ...$paths,
                    'verification_status' => BorrowingVerification::STATUS_PENDING,
                    'submitted_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            // Also covers a failure at commit, so no document is left without a row pointing to it.
            Storage::disk(self::DISK)->delete(array_values($paths));

            throw $exception;
        }
    }

    public function approve(BorrowingVerification $verification, User $reviewer, ?string $remarks): void
    {
        $this->review($verification, $reviewer, BorrowingVerification::STATUS_APPROVED, $remarks);
    }

    public function reject(BorrowingVerification $verification, User $reviewer, string $remarks): void
    {
        $this->review($verification, $reviewer, BorrowingVerification::STATUS_REJECTED, $remarks);
    }

    private function review(BorrowingVerification $verification, User $reviewer, string $status, ?string $remarks): void
    {
        DB::transaction(function () use ($verification, $reviewer, $status, $remarks) {
            // Locked so two staff members reviewing at once cannot both decide the same submission.
            $current = BorrowingVerification::whereKey($verification->getKey())->lockForUpdate()->firstOrFail();

            if ($current->verification_status !== BorrowingVerification::STATUS_PENDING) {
                throw ValidationException::withMessages(['form' => 'This submission has already been reviewed.']);
            }

            // The student's row is locked too, so an account decision cannot change it mid-review.
            $student = User::withTrashed()->whereKey($current->user_id)->lockForUpdate()->first();

            if ($blocker = self::reviewBlocker($student)) {
                throw ValidationException::withMessages(['form' => "This submission can no longer be reviewed. {$blocker}"]);
            }

            $current->forceFill([
                'verification_status' => $status,
                'reviewed_by' => $reviewer->getKey(),
                'review_remarks' => filled($remarks) ? $remarks : null,
                'reviewed_at' => now(),
            ])->save();

            $verification->setRawAttributes($current->getAttributes(), true);
        });
    }
}
