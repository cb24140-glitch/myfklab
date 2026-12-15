<?php

namespace App\Services\Module4\Dashboard;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\DashboardSection;

/** Students: their own active points, outstanding fines and resolved/waived history. */
final class StudentPenaltySummary implements DashboardSection
{
    public function view(): string
    {
        return 'module4.dashboard.student';
    }

    public function data(User $user): array
    {
        $own = Penalty::query()->where('user_id', $user->user_id);
        $active = (clone $own)->where('penalty_status', 'active');

        return [
            'activeCount' => (clone $active)->count(),
            'totalPoints' => (int) (clone $active)->sum('points_assigned'),
            'outstandingFine' => (float) (clone $active)->sum('fine_amount'),
            'resolvedCount' => (clone $own)->whereIn('penalty_status', ['cleared', 'waived'])->count(),
        ];
    }
}
