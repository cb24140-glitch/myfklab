<?php

namespace App\Services\Module1\Attention;

use App\Models\User;
use App\Support\Workspace\AttentionSource;
use Illuminate\Support\Carbon;

/** System Administrators: accounts waiting for approval. */
final class PendingAccounts implements AttentionSource
{
    public function items(User $user): array
    {
        $pending = User::where('account_status', User::STATUS_PENDING);
        $count = $pending->count();

        if ($count === 0) {
            return [];
        }

        $oldest = $pending->min('created_at');

        return [[
            'icon' => 'user-check',
            'title' => trans_choice('{1} 1 account is waiting for approval|[2,*] :count accounts are waiting for approval', $count),
            'detail' => $oldest ? 'Oldest registered '.Carbon::parse($oldest)->diffForHumans() : null,
            'url' => route('m1.users.index', ['status' => User::STATUS_PENDING]),
        ]];
    }
}
