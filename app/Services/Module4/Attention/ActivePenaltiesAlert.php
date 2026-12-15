<?php

namespace App\Services\Module4\Attention;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\AttentionSource;

/**
 * Students: active penalties that still need their attention.
 * Counts and amounts are derived from the student's own penalty records.
 */
final class ActivePenaltiesAlert implements AttentionSource
{
    public function items(User $user): array
    {
        $active = Penalty::query()
            ->where('user_id', $user->user_id)
            ->where('penalty_status', 'active');

        $count = (clone $active)->count();

        if ($count === 0) {
            return [];
        }

        $points = (int) (clone $active)->sum('points_assigned');
        $fine = (float) (clone $active)->sum('fine_amount');

        return [[
            'icon' => 'alert',
            'title' => trans_choice(
                '{1} 1 active penalty needs your attention|[2,*] :count active penalties need your attention',
                $count,
            ),
            'detail' => $points.' points assigned · RM '.number_format($fine, 2).' outstanding fines',
            'url' => route('m4.student.penalties.index', ['status' => 'active']),
        ]];
    }
}
