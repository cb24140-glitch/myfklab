<?php

namespace App\Support\Workspace;

use App\Models\User;

/**
 * What needs the signed-in person's attention, shown under the notifications button. Each module
 * contributes through the sources registered for the role in config/workspace.php.
 */
class Attention
{
    /**
     * @return list<array{icon: string, title: string, detail: string|null, url: string}>
     */
    public function for(User $user): array
    {
        return collect(config("workspace.attention.{$user->role}", []))
            ->flatMap(fn (string $source): array => app($source)->items($user))
            ->values()
            ->all();
    }
}
