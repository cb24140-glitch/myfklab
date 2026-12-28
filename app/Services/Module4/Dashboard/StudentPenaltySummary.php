<?php

namespace App\Services\Module4\Dashboard;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\DashboardSection;

class StudentPenaltySummary implements DashboardSection
{
    public function view(): string
    {
        return 'module4.dashboard.student';
    }

    public function data(User $user): array
    {
        $penalties = Penalty::query()->where('user_id', $user->user_id);
        $active = (clone $penalties)->where('penalty_status', 'active');

        return [
            'activeCount' => (clone $active)->count(),
            'totalPoints' => (clone $active)->sum('points_assigned'),
            'outstandingFine' => (clone $active)->sum('fine_amount'),
            'resolvedCount' => (clone $penalties)->whereIn('penalty_status', ['cleared', 'waived'])->count(),
        ];
    }
}
