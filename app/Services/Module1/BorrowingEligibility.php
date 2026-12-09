<?php

namespace App\Services\Module1;

use App\Models\BorrowingVerification;
use App\Models\User;
use App\Support\AccountAccess;

/**
 * Whether a student may borrow equipment: the integration contract Module 3 consumes.
 *
 * Account approval and borrowing verification are separate decisions. An Approved account can
 * sign in and use Module 2 reservations whatever its verification state; only borrowing (Module 3)
 * also requires the student's latest borrowing verification to be Approved.
 */
final class BorrowingEligibility
{
    public const NOT_A_STUDENT = 'not-a-student';
    public const ACCOUNT_NOT_APPROVED = 'account-not-approved';
    public const NOT_SUBMITTED = 'not-submitted';
    public const PENDING = 'pending';
    public const REJECTED = 'rejected';
    public const ELIGIBLE = 'eligible';

    public function canBorrow(User $user): bool
    {
        return $this->status($user) === self::ELIGIBLE;
    }

    /** One of the class constants, so callers can explain why a student cannot borrow yet. */
    public function status(User $user): string
    {
        if ($user->role !== User::ROLE_STUDENT) {
            return self::NOT_A_STUDENT;
        }

        if (! AccountAccess::allows($user)) {
            return self::ACCOUNT_NOT_APPROVED;
        }

        return match ($this->latest($user)?->verification_status) {
            null => self::NOT_SUBMITTED,
            BorrowingVerification::STATUS_APPROVED => self::ELIGIBLE,
            BorrowingVerification::STATUS_REJECTED => self::REJECTED,
            default => self::PENDING,
        };
    }

    /** A sentence for the student, suitable for a Module 3 page that has to refuse a request. */
    public function message(User $user): string
    {
        return match ($this->status($user)) {
            self::ELIGIBLE => 'You can borrow equipment.',
            self::PENDING => 'Your borrowing verification is waiting for review by Lab Technical Staff.',
            self::REJECTED => 'Your borrowing verification was not approved. Submit new documents to borrow equipment.',
            self::NOT_SUBMITTED => 'Submit your borrowing verification documents before you borrow equipment.',
            self::ACCOUNT_NOT_APPROVED => 'Your account is not approved.',
            default => 'Only students borrow equipment.',
        };
    }

    public function latest(User $user): ?BorrowingVerification
    {
        return $user->borrowingVerifications()->latest('submitted_at')->latest('verification_id')->first();
    }
}
