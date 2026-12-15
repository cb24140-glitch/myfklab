<?php

namespace App\Http\Controllers\Module4;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module4\StorePenaltyRequest;
use App\Http\Requests\Module4\StorePenaltyRuleRequest;
use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenaltyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => (string) $request->input('status', ''),
            'rule' => (string) $request->input('rule', ''),
        ];

        $query = Penalty::query()
            ->with([
                'user' => fn ($query) => $query->withTrashed(),
                'rule',
                'issuer' => fn ($query) => $query->withTrashed(),
                'resolver' => fn ($query) => $query->withTrashed(),
            ])
            ->when($filters['status'] !== '' && in_array($filters['status'], Penalty::STATUSES, true), function ($q) use ($filters) {
                $q->where('penalty_status', $filters['status']);
            })
            ->when($filters['rule'] !== '', function ($q) use ($filters) {
                $q->where('rule_id', (int) $filters['rule']);
            })
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $search = $filters['q'];
                $q->where(function ($sub) use ($search) {
                    $sub->where('qr_code', 'like', "%{$search}%")
                        ->orWhere('penalty_id', $search)
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            // Historical penalties remain searchable after a student's soft deletion.
                            $userQuery->withTrashed()->where(function ($identity) use ($search) {
                                $identity->where('full_name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                        })
                        ->orWhereHas('rule', function ($ruleQuery) use ($search) {
                            $ruleQuery->where('violation_type', 'like', "%{$search}%");
                        });
                });
            });

        $total = Penalty::query()->count();
        $penalties = $query
            ->orderByDesc('issued_at')
            ->orderByDesc('penalty_id')
            ->paginate(15)
            ->withQueryString();

        $rules = PenaltyRule::query()->orderBy('violation_type')->get();

        return view('module4.penalties.index', compact('penalties', 'rules', 'filters', 'total'));
    }

    public function studentIndex(Request $request): View
    {
        $user = $request->user();
        $status = (string) $request->input('status', '');

        $penalties = Penalty::query()
            ->where('user_id', $user->user_id)
            ->with([
                'rule',
                'issuer' => fn ($query) => $query->withTrashed(),
                'resolver' => fn ($query) => $query->withTrashed(),
            ])
            ->when($status !== '' && in_array($status, Penalty::STATUSES, true), function ($q) use ($status) {
                $q->where('penalty_status', $status);
            })
            ->orderByDesc('issued_at')
            ->orderByDesc('penalty_id')
            ->paginate(15)
            ->withQueryString();

        return view('module4.student.index', compact('penalties', 'status'));
    }

    public function create(): View
    {
        $students = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->orderBy('full_name')
            ->get();

        $rules = PenaltyRule::query()->orderBy('violation_type')->get();

        return view('module4.penalties.create', compact('students', 'rules'));
    }

    public function store(StorePenaltyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $rule = PenaltyRule::query()->findOrFail($data['rule_id']);

        $suspensionDays = (int) $rule->suspension_days;
        $restrictionUntil = $data['restriction_until']
            ?? ($suspensionDays > 0 ? now()->addDays($suspensionDays) : null);

        Penalty::query()->create([
            'user_id' => $data['user_id'],
            'rule_id' => $rule->rule_id,
            'booking_id' => $data['booking_id'] ?? null,
            'request_id' => $data['request_id'] ?? null,
            'points_assigned' => $data['points_assigned'] ?? $rule->default_penalty_points,
            'fine_amount' => $data['fine_amount'] ?? $rule->default_fine_amount,
            'restriction_until' => $restrictionUntil,
            'penalty_status' => 'active',
            'issued_by' => $request->user()->user_id,
            'resolved_by' => null,
            'resolved_at' => null,
            'qr_code' => $data['qr_code'] ?? ('PEN-' . strtoupper(uniqid())),
            'payment_due_date' => $data['payment_due_date'] ?? now()->addDays(14)->toDateString(),
        ]);

        return redirect()
            ->route('m4.penalties.index')
            ->with('status', 'Penalty issued successfully.');
    }

    public function show(Request $request, Penalty $penalty): View
    {
        $user = $request->user();

        if ($user->role === User::ROLE_STUDENT && (int) $penalty->user_id !== (int) $user->user_id) {
            abort(403);
        }

        $penalty->load([
            'user' => fn ($query) => $query->withTrashed(),
            'rule',
            'slotBooking',
            'borrowingRequest',
            'issuer' => fn ($query) => $query->withTrashed(),
            'resolver' => fn ($query) => $query->withTrashed(),
        ]);

        return view('module4.penalties.show', compact('penalty'));
    }

    public function clear(Request $request, Penalty $penalty): RedirectResponse
    {
        $this->resolveActivePenalty($request, $penalty, 'cleared');

        return back()->with('status', 'Penalty marked as cleared.');
    }

    public function waive(Request $request, Penalty $penalty): RedirectResponse
    {
        $this->resolveActivePenalty($request, $penalty, 'waived');

        return back()->with('status', 'Penalty marked as waived.');
    }

    private function resolveActivePenalty(Request $request, Penalty $penalty, string $status): void
    {
        // A conditional update prevents repeated or concurrent resolutions from
        // overwriting the original status, resolver or resolution timestamp.
        $updated = Penalty::query()
            ->whereKey($penalty->getKey())
            ->where('penalty_status', 'active')
            ->update([
                'penalty_status' => $status,
                'resolved_by' => $request->user()->user_id,
                'resolved_at' => now(),
            ]);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'form' => 'Only an active penalty can be cleared or waived.',
            ]);
        }
    }

    public function rulesIndex(): View
    {
        $rules = PenaltyRule::query()
            ->withCount('penalties')
            ->orderBy('violation_type')
            ->get();

        return view('module4.admin.rules', compact('rules'));
    }

    public function storeRule(StorePenaltyRuleRequest $request): RedirectResponse
    {
        PenaltyRule::query()->create($request->validated());

        return back()->with('status', 'Penalty rule created.');
    }

    public function updateRule(StorePenaltyRuleRequest $request, PenaltyRule $rule): RedirectResponse
    {
        $rule->update($request->validated());

        return back()->with('status', 'Penalty rule updated.');
    }

    public function reports(): View
    {
        $byStatus = Penalty::query()
            ->selectRaw('penalty_status, COUNT(*) as total, COALESCE(SUM(fine_amount), 0) as total_fine, COALESCE(SUM(points_assigned), 0) as total_points')
            ->groupBy('penalty_status')
            ->get();

        $byRule = PenaltyRule::query()
            ->withCount('penalties')
            ->withSum('penalties', 'fine_amount')
            ->withSum('penalties', 'points_assigned')
            ->orderByDesc('penalties_count')
            ->get();

        return view('module4.admin.reports', compact('byStatus', 'byRule'));
    }
}
