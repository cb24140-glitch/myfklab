<?php

namespace App\Services\Module4\Dashboard;

use App\Models\Penalty;
use App\Models\User;
use App\Support\Workspace\DashboardSection;

/** Lab Technical Staff: active cases, overdue fines and penalties issued by the signed-in staff member. */
final class StaffPenaltySummary implements DashboardSection
{
    public function view(): string
    {
        return 'module4.dashboard.staff';
    }

    public function data(User $user): array
    {
        $active = Penalty::query()->where('penalty_status', 'active');

        $overdueCount = (clone $active)
            ->where('fine_amount', '>', 0)
            ->whereNotNull('payment_due_date')
            ->whereDate('payment_due_date', '<', today())
            ->count();

        return [
            'activeCount' => (clone $active)->count(),
            'overdueCount' => $overdueCount,
            'issuedByMeCount' => Penalty::query()->where('issued_by', $user->user_id)->count(),
            'totalFineActive' => (float) (clone $active)->sum('fine_amount'),
        ];
    }
}
