<?php

use App\Models\User;
use App\Services\Module1\Attention\PendingAccounts;
use App\Services\Module1\Attention\PendingVerifications;
use App\Services\Module1\Attention\VerificationOutcome;
use App\Services\Module4\Attention\ActivePenaltiesAlert;
use App\Services\Module4\Attention\OverduePenaltiesAlert;
use App\Services\Module4\Dashboard\AdminPenaltySummary;
use App\Services\Module4\Dashboard\StaffPenaltySummary;
use App\Services\Module4\Dashboard\StudentPenaltySummary;

/*
|--------------------------------------------------------------------------
| Workspace extension points
|--------------------------------------------------------------------------
|
| How modules add to the shared workspace without editing it (see docs/WORKSPACE.md).
|
| attention:          classes implementing App\Support\Workspace\AttentionSource; their items
|                     appear in the notifications menu for that role.
| dashboard_sections: classes implementing App\Support\Workspace\DashboardSection; each renders
|                     below Module 1's content on that role's dashboard, in this order.
|
| Add only your own module's classes, and send the change to the project leader for review.
|
*/

return [

    'attention' => [
        User::ROLE_SYSTEM_ADMINISTRATOR => [
            PendingAccounts::class,
            // --- Module 4: Penalty Management ---
            OverduePenaltiesAlert::class,
        ],
        User::ROLE_LAB_TECHNICAL_STAFF => [
            PendingVerifications::class,
            // --- Module 4: Penalty Management ---
            OverduePenaltiesAlert::class,
        ],
        User::ROLE_STUDENT => [
            VerificationOutcome::class,
            // --- Module 4: Penalty Management ---
            ActivePenaltiesAlert::class,
        ],
    ],

    'dashboard_sections' => [
        User::ROLE_SYSTEM_ADMINISTRATOR => [
            // --- Module 4: Penalty Management ---
            AdminPenaltySummary::class,
        ],
        User::ROLE_LAB_TECHNICAL_STAFF => [
            // --- Module 4: Penalty Management ---
            StaffPenaltySummary::class,
        ],
        User::ROLE_STUDENT => [
            // --- Module 4: Penalty Management ---
            StudentPenaltySummary::class,
        ],
    ],

];