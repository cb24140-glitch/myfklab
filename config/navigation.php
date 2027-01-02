<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Role navigation (Module 1)
|--------------------------------------------------------------------------
|
| Menu items per role, keyed by the approved User::ROLES values. Only
| Module 1 destinations are listed. Modules 2, 3 and 4 add their own items
| when they are integrated.
|
| 'route' is the Laravel route name of the real page. It stays null until
| that page exists; App\Support\Navigation hides items without a URL, and
| dashboard shortcuts to an item appear only once its route is set.
| 'short' is the label used in the collapsed rail and the phone bottom bar.
|
*/

return [

    'groups' => [
        'workspace' => 'Workspace',
        'account' => 'Account',
    ],

    'roles' => [

        User::ROLE_LAB_TECHNICAL_STAFF => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'short' => 'Dashboard', 'icon' => 'dashboard', 'group' => 'workspace', 'route' => 'staff.dashboard'],
            ['key' => 'equipment', 'label' => 'Equipment', 'short' => 'Equipment', 'icon' => 'package', 'group' => 'workspace', 'route' => 'm1.equipment.index'],
            ['key' => 'qr-lookup', 'label' => 'QR lookup', 'short' => 'QR lookup', 'icon' => 'qr-code', 'group' => 'workspace', 'route' => 'm1.qr.lookup'],
            ['key' => 'verifications', 'label' => 'Verification review', 'short' => 'Reviews', 'icon' => 'clipboard-check', 'group' => 'workspace', 'route' => 'm1.verifications.index'],
            ['key' => 'profile', 'label' => 'My profile', 'short' => 'Profile', 'icon' => 'user', 'group' => 'account', 'route' => 'm1.profile.show'],

            // --- Module 4: Penalty Management ---
            ['key' => 'penalties', 'label' => 'Penalties', 'short' => 'Penalties', 'icon' => 'alert', 'group' => 'workspace', 'route' => 'm4.penalties.index'],
            ['key' => 'penalty-rules', 'label' => 'Penalty rules', 'short' => 'Rules', 'icon' => 'file-text', 'group' => 'workspace', 'route' => 'm4.admin.rules.index'],
            ['key' => 'penalty-reports', 'label' => 'Penalty reports', 'short' => 'Reports', 'icon' => 'clock', 'group' => 'workspace', 'route' => 'm4.reports.index'],
        ],

        User::ROLE_STUDENT => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'short' => 'Dashboard', 'icon' => 'dashboard', 'group' => 'workspace', 'route' => 'student.dashboard'],
            ['key' => 'verification', 'label' => 'Borrowing verification', 'short' => 'Verification', 'icon' => 'shield-check', 'group' => 'workspace', 'route' => 'm1.verification.index'],
            ['key' => 'profile', 'label' => 'My profile', 'short' => 'Profile', 'icon' => 'user', 'group' => 'account', 'route' => 'm1.profile.show'],

            // --- Module 4: Penalty Management ---
            ['key' => 'my-penalties', 'label' => 'My penalties', 'short' => 'Penalties', 'icon' => 'alert', 'group' => 'workspace', 'route' => 'm4.student.penalties.index'],
            ['key' => 'penalty-reports', 'label' => 'My penalty report', 'short' => 'Report', 'icon' => 'clock', 'group' => 'workspace', 'route' => 'm4.reports.index'],
        ],

        User::ROLE_SYSTEM_ADMINISTRATOR => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'short' => 'Dashboard', 'icon' => 'dashboard', 'group' => 'workspace', 'route' => 'admin.dashboard'],
            ['key' => 'users', 'label' => 'User management', 'short' => 'Users', 'icon' => 'users', 'group' => 'workspace', 'route' => 'm1.users.index'],
            ['key' => 'profile', 'label' => 'My profile', 'short' => 'Profile', 'icon' => 'user', 'group' => 'account', 'route' => 'm1.profile.show'],

            // --- Module 4: Penalty Management ---
            ['key' => 'penalties', 'label' => 'Penalties', 'short' => 'Penalties', 'icon' => 'alert', 'group' => 'workspace', 'route' => 'm4.penalties.index'],
            ['key' => 'penalty-rules', 'label' => 'Penalty rules', 'short' => 'Rules', 'icon' => 'file-text', 'group' => 'workspace', 'route' => 'm4.admin.rules.index'],
            ['key' => 'penalty-reports', 'label' => 'Penalty reports', 'short' => 'Reports', 'icon' => 'clock', 'group' => 'workspace', 'route' => 'm4.reports.index'],
        ],

    ],

];