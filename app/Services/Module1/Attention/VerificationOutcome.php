<?php

namespace App\Services\Module1\Attention;

use App\Models\BorrowingVerification;
use App\Models\User;
use App\Services\Module1\BorrowingEligibility;
use App\Support\Workspace\AttentionSource;

/** Students: the outcome of their latest borrowing verification, for two weeks after the review. */
final class VerificationOutcome implements AttentionSource
{
    private const OUTCOME_DAYS = 14;

    public function __construct(private readonly BorrowingEligibility $eligibility) {}

    public function items(User $user): array
    {
        $latest = $this->eligibility->latest($user);

        if (! $latest?->reviewed_at || $latest->verification_status === BorrowingVerification::STATUS_PENDING) {
            return [];
        }

        if ($latest->reviewed_at->lt(now()->subDays(self::OUTCOME_DAYS))) {
            return [];
        }

        $approved = $latest->verification_status === BorrowingVerification::STATUS_APPROVED;

        return [[
            'icon' => $approved ? 'shield-check' : 'alert',
            'title' => $approved ? 'Your borrowing verification was approved' : 'Your borrowing verification was not approved',
            'detail' => 'Reviewed '.$latest->reviewed_at->diffForHumans(),
            'url' => route('m1.verification.index'),
        ]];
    }
}
