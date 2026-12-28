<?php

namespace App\Services\Module4\Dashboard;

use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\User;
use App\Support\Workspace\DashboardSection;

class AdminPenaltySummary implements DashboardSection
{
    public function view(): string
    {
        return 'module4.dashboard.admin';
    }

    public function data(User $user): array
    {
        return [
            'activeCount' => Penalty::query()->where('penalty_status', 'active')->count(),
            'clearedCount' => Penalty::query()->where('penalty_status', 'cleared')->count(),
            'waivedCount' => Penalty::query()->where('penalty_status', 'waived')->count(),
            'rulesCount' => PenaltyRule::query()->count(),
            'totalFineAll' => Penalty::query()->sum('fine_amount'),
        ];
    }
}
