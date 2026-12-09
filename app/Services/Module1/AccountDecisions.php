<?php

namespace App\Services\Module1;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Account approval (Module 1). Records who decided and when in User.verified_by / verified_at.
 * The approved schema keeps only the latest decision per account; there is no decision history table.
 *
 * Locking: only rows locked by primary key, never a scan of the User table. A decision locks the
 * account being decided; a change that could remove an approved System Administrator also locks
 * the approved administrators' rows. Every such change goes through keepingAnAdministrator(), so
 * two of them always contend for the same administrator rows and run one after the other.
 */
final class AccountDecisions
{
    public function approve(User $account, User $administrator): void
    {
        DB::transaction(function () use ($account, $administrator) {
            $this->ensureNotDeleted($this->lock([$account->getKey()])->first());
            $this->decide($account, $administrator, User::STATUS_APPROVED);
        });
    }

    public function reject(User $account, User $administrator): void
    {
        $this->keepingAnAdministrator($account, 'reject', fn () => $this->decide($account, $administrator, User::STATUS_REJECTED));
    }

    /**
     * Runs a change that could remove an approved System Administrator (reject, delete, role change)
     * only if another approved administrator remains, checked against the locked, current rows.
     */
    public function keepingAnAdministrator(User $account, string $action, callable $change): mixed
    {
        return DB::transaction(function () use ($account, $action, $change) {
            // Which rows to lock comes from a plain read; the decision below uses only the locked,
            // current values, so a change committed in between is still seen.
            $administrators = User::where('role', User::ROLE_SYSTEM_ADMINISTRATOR)
                ->where('account_status', User::STATUS_APPROVED)
                ->pluck('user_id');

            $locked = $this->lock([...$administrators, $account->getKey()]);
            $current = $locked->firstWhere('user_id', $account->getKey());

            $this->ensureNotDeleted($current);
            $this->guardLastAdministrator($current, $locked, $action);

            return $change();
        });
    }

    /**
     * Locks the given accounts by primary key, in key order so concurrent decisions cannot deadlock,
     * and returns their current values (a locking read sees the latest committed row).
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, User>
     */
    private function lock(array $ids): Collection
    {
        return User::withTrashed()
            ->whereKey(array_values(array_unique($ids)))
            ->orderBy('user_id')
            ->lockForUpdate()
            ->get(['user_id', 'role', 'account_status', 'deleted_at']);
    }

    /** Another administrator may have deleted the account since this page was opened. */
    private function ensureNotDeleted(?User $current): void
    {
        if ($current === null || $current->trashed()) {
            throw ValidationException::withMessages(['account' => 'This account has been deleted, so it cannot be changed.']);
        }
    }

    /** Keeps at least one approved System Administrator, so user management can never be locked out. */
    private function guardLastAdministrator(User $account, Collection $locked, string $action): void
    {
        if ($account->role !== User::ROLE_SYSTEM_ADMINISTRATOR || $account->account_status !== User::STATUS_APPROVED || $account->trashed()) {
            return;
        }

        $others = $locked->contains(fn (User $user): bool => (string) $user->getKey() !== (string) $account->getKey()
            && $user->role === User::ROLE_SYSTEM_ADMINISTRATOR
            && $user->account_status === User::STATUS_APPROVED
            && ! $user->trashed());

        if (! $others) {
            throw ValidationException::withMessages([
                'account' => "You cannot {$action} the only approved System Administrator.",
            ]);
        }
    }

    private function decide(User $account, User $administrator, string $status): void
    {
        if ($account->is($administrator)) {
            throw ValidationException::withMessages(['account' => 'You cannot change the status of your own account.']);
        }

        $account->forceFill([
            'account_status' => $status,
            'verified_by' => $administrator->getKey(),
            'verified_at' => now(),
        ])->save();
    }
}
