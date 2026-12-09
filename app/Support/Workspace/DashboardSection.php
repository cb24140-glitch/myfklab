<?php

namespace App\Support\Workspace;

use App\Models\User;

/**
 * A module's section on a role dashboard. Register implementations per role in
 * config/workspace.php ("dashboard_sections"); each renders below Module 1's content, in order.
 */
interface DashboardSection
{
    /** The Blade view to render, owned by the contributing module (for example "module2.dashboard.student"). */
    public function view(): string;

    /** Data for that view, from real records only. */
    public function data(User $user): array;
}
