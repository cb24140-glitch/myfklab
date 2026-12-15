<?php

namespace App\Services\Module4\Attention;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\AttentionSource;
use Illuminate\Support\Carbon;

/**
 * Lab Technical Staff and System Administrators: active fines whose payment due date has passed.
 * A zero-value penalty is not treated as an overdue payment.
 */
final class OverduePenaltiesAlert implements AttentionSource
{
    public function items(User $user): array
    {
        $overdue = Penalty::query()
            ->where('penalty_status', 'active')
            ->where('fine_amount', '>', 0)
            ->whereNotNull('payment_due_date')
            ->whereDate('payment_due_date', '<', today());

        $count = (clone $overdue)->count();

        if ($count === 0) {
            return [];
        }

        $oldestDue = (clone $overdue)->min('payment_due_date');

        return [[
            'icon' => 'alert',
            'title' => trans_choice(
                '{1} 1 active penalty has an overdue payment|[2,*] :count active penalties have overdue payments',
                $count,
            ),
            'detail' => $oldestDue
                ? 'Oldest overdue payment due '.Carbon::parse($oldestDue)->format('j M Y')
                : null,
            'url' => route('m4.penalties.index', ['status' => 'active']),
        ]];
    }
}
