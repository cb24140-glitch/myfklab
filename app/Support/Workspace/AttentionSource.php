<?php

namespace App\Support\Workspace;

use App\Models\User;

/**
 * Contributes items to the notifications menu. Register implementations per role in
 * config/workspace.php ("attention"). Items are derived from current records; there is no
 * notifications table.
 */
interface AttentionSource
{
    /**
     * @return list<array{icon: string, title: string, detail: string|null, url: string}>
     */
    public function items(User $user): array;
}
