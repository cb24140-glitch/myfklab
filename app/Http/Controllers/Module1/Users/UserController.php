<?php

namespace App\Http\Controllers\Module1\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module1\Users\UserRequest;
use App\Models\User;
use App\Services\Module1\AccountDecisions;
use App\Services\Module1\BorrowingEligibility;
use App\Support\Search;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * User management and account approval for System Administrators (Module 1).
 */
class UserController extends Controller
{
    public function __construct(private readonly AccountDecisions $decisions) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'status' => ['nullable', Rule::in(User::ACCOUNT_STATUSES)],
        ]);

        $search = trim($filters['q'] ?? '');
        $pattern = Search::contains($search);

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('full_name', 'like', $pattern)
                ->orWhere('university_id', 'like', $pattern)
                ->orWhere('email', 'like', $pattern)))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('account_status', $status))
            // Pending accounts first, because they are waiting for a decision.
            ->orderByRaw('account_status = ? desc', [User::STATUS_PENDING])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('module1.users.index', [
            'users' => $users,
            'filters' => ['q' => $search, 'role' => $filters['role'] ?? null, 'status' => $filters['status'] ?? null],
            'statusCounts' => User::query()->selectRaw('account_status, count(*) as total')->groupBy('account_status')->pluck('total', 'account_status'),
        ]);
    }

    public function create(): View
    {
        return view('module1.users.create', ['user' => new User(['role' => User::ROLE_STUDENT])]);
    }

    /** Accounts created by an administrator are approved immediately, with the administrator recorded as the decider. */
    public function store(UserRequest $request): RedirectResponse
    {
        $profile = $request->profile();
        $user = new User($profile);

        try {
            $user->forceFill([
                'password' => $request->validated('password'),
                'account_status' => User::STATUS_APPROVED,
                'verified_by' => $request->user()->getKey(),
                'verified_at' => now(),
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyTaken($profile);
        }

        return redirect()->route('m1.users.show', $user)->with('status', 'Account created and approved.');
    }

    public function show(User $user, BorrowingEligibility $eligibility): View
    {
        $user->load('verifier:user_id,full_name');

        return view('module1.users.show', [
            'account' => $user,
            'verification' => $user->role === User::ROLE_STUDENT ? $eligibility->latest($user) : null,
            'isSelf' => $user->is(request()->user()),
        ]);
    }

    public function edit(User $user): View
    {
        return view('module1.users.edit', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $profile = $request->profile();

        $isSelf = $user->is($request->user());

        if ($profile['role'] !== $user->role && $isSelf) {
            throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
        }

        $save = function () use ($user, $profile, $request) {
            $user->fill($profile);

            if (filled($request->validated('password'))) {
                $user->password = $request->validated('password');
            }

            $user->save();
        };

        try {
            $user->role === User::ROLE_SYSTEM_ADMINISTRATOR && $profile['role'] !== $user->role
                ? $this->decisions->keepingAnAdministrator($user, 'change the role of', $save)
                : $save();
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyTaken($profile, $user);
        }

        // The session stores the account's password hash; refresh the signed-in copy so changing
        // your own password here does not sign you out on the next request.
        if ($isSelf) {
            Auth::guard('web')->setUser($user);
        }

        return redirect()->route('m1.users.show', $user)->with('status', 'Account updated.');
    }

    /** Soft delete: the row stays, so bookings, loans, penalties and reviews keep pointing at it. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['account' => 'You cannot delete your own account.']);
        }

        $this->decisions->keepingAnAdministrator($user, 'delete', fn () => $user->delete());

        return redirect()->route('m1.users.index')->with('status', "{$user->full_name}'s account was deleted. Their records are kept.");
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->decisions->approve($user, $request->user());

        return back()->with('status', "{$user->full_name}'s account is approved.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $this->decisions->reject($user, $request->user());

        return back()->with('status', "{$user->full_name}'s account is not approved.");
    }

    /**
     * Two administrators can pass the unique rules at the same moment; the database's unique
     * indexes then refuse the second save. This turns that refusal into the same field messages the
     * rules give, without showing the database error. Deleted accounts still reserve their values.
     */
    private function alreadyTaken(array $profile, ?User $except = null): ValidationException
    {
        $taken = fn (string $field): bool => User::withTrashed()
            ->where($field, $profile[$field])
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->exists();

        $messages = array_filter([
            'university_id' => $taken('university_id') ? 'Another account already uses this University ID.' : null,
            'email' => $taken('email') ? 'Another account already uses this email.' : null,
        ]);

        return ValidationException::withMessages($messages ?: ['form' => 'Another account already uses this University ID or email. Check the details and try again.']);
    }
}
