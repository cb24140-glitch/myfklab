<?php

namespace App\Services\Module4\Dashboard;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\DashboardSection;

class StaffPenaltySummary implements DashboardSection
{
    public function view(): string
    {
        return 'module4.dashboard.staff';
    }

    public function data(User $user): array
    {
        $active = Penalty::query()->where('penalty_status', 'active');

        return [
            'activeCount' => (clone $active)->count(),
            'overdueCount' => (clone $active)
                ->whereNotNull('payment_due_date')
                ->whereDate('payment_due_date', '<', now()->toDateString())
                ->count(),
            'issuedByMeCount' => Penalty::query()->where('issued_by', $user->user_id)->count(),
            'totalFineActive' => (clone $active)->sum('fine_amount'),
        ];
    }
}
