<?php

namespace App\Services\Module4\Attention;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\AttentionSource;

class OverduePenaltiesAlert implements AttentionSource
{
    public function items(User $user): array
    {
        $count = Penalty::query()
            ->where('penalty_status', 'active')
            ->whereNotNull('payment_due_date')
            ->whereDate('payment_due_date', '<', now()->toDateString())
            ->count();

        if ($count === 0) {
            return [];
        }

        return [[
            'icon' => 'alert',
            'title' => 'Overdue penalties',
            'detail' => $count === 1 ? '1 active penalty has passed its payment deadline.' : $count.' active penalties have passed their payment deadlines.',
            'url' => route('m4.penalties.index', ['status' => 'active']),
        ]];
    }
}
