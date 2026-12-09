<?php

namespace App\Services\Module1\Attention;

use App\Models\User;
use App\Services\Module1\VerificationSubmissions;
use App\Support\Workspace\AttentionSource;
use Illuminate\Support\Carbon;

/** Lab Technical Staff: borrowing verifications waiting for review. */
final class PendingVerifications implements AttentionSource
{
    public function items(User $user): array
    {
        $pending = VerificationSubmissions::awaitingReview();
        $count = $pending->count();

        if ($count === 0) {
            return [];
        }

        $oldest = $pending->min('submitted_at');

        return [[
            'icon' => 'clipboard-check',
            'title' => trans_choice('{1} 1 verification is waiting for review|[2,*] :count verifications are waiting for review', $count),
            'detail' => $oldest ? 'Oldest submitted '.Carbon::parse($oldest)->diffForHumans() : null,
            'url' => route('m1.verifications.index'),
        ]];
    }
}
