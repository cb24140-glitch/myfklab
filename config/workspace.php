<?php

use App\Models\User;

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
        User::ROLE_SYSTEM_ADMINISTRATOR => [],
        User::ROLE_LAB_TECHNICAL_STAFF => [],
        User::ROLE_STUDENT => [],
    ],

    'dashboard_sections' => [
        User::ROLE_SYSTEM_ADMINISTRATOR => [],
        User::ROLE_LAB_TECHNICAL_STAFF => [],
        User::ROLE_STUDENT => [],
    ],

];
