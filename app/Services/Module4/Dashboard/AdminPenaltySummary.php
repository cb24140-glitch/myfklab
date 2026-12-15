<?php

namespace App\Services\Module4\Dashboard;

use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\User;
use App\Support\Workspace\DashboardSection;

/** System Administrators: system-wide penalty status and rule totals. */
final class AdminPenaltySummary implements DashboardSection
{
    public function view(): string
    {
        return 'module4.dashboard.admin';
    }

    public function data(User $user): array
    {
        $counts = Penalty::query()
            ->selectRaw('penalty_status, COUNT(*) as total')
            ->groupBy('penalty_status')
            ->pluck('total', 'penalty_status');

        return [
            'activeCount' => (int) ($counts['active'] ?? 0),
            'clearedCount' => (int) ($counts['cleared'] ?? 0),
            'waivedCount' => (int) ($counts['waived'] ?? 0),
            'rulesCount' => PenaltyRule::query()->count(),
            'totalFineAll' => (float) Penalty::query()->sum('fine_amount'),
        ];
    }
}
