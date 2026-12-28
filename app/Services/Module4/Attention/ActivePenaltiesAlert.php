<?php

namespace App\Services\Module4\Attention;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\AttentionSource;

class ActivePenaltiesAlert implements AttentionSource
{
    public function items(User $user): array
    {
        $count = Penalty::query()
            ->where('user_id', $user->user_id)
            ->where('penalty_status', 'active')
            ->count();

        if ($count === 0) {
            return [];
        }

        return [[
            'icon' => 'alert',
            'title' => 'Active penalties',
            'detail' => $count === 1 ? 'You have 1 active penalty.' : 'You have '.$count.' active penalties.',
            'url' => route('m4.student.penalties.index', ['status' => 'active']),
        ]];
    }
}
