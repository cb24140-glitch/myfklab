<?php

namespace App\Http\Controllers\Module4;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module4\StorePenaltyRequest;
use App\Http\Requests\Module4\StorePenaltyRuleRequest;
use App\Models\BorrowingRequest;
use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\SlotBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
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

    public function relatedRecords(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:User,user_id'],
            'booking_date' => ['nullable', 'date'],
            'borrowing_date' => ['nullable', 'date'],
        ]);

        $student = User::query()
            ->where('user_id', $data['user_id'])
            ->where('role', User::ROLE_STUDENT)
            ->firstOrFail();

        $bookings = empty($data['booking_date']) ? collect() : SlotBooking::query()
            ->where('user_id', $student->user_id)
            ->whereDate('booking_date', $data['booking_date'])
            ->with(['space.venue'])
            ->orderBy('start_time')
            ->limit(50)
            ->get()
            ->map(fn (SlotBooking $booking): array => [
                'id' => $booking->booking_id,
                'label' => sprintf(
                    'Booking #%d · %s %s–%s · %s / %s · %s',
                    $booking->booking_id,
                    $booking->booking_date->format('Y-m-d'),
                    substr((string) $booking->start_time, 0, 5),
                    substr((string) $booking->end_time, 0, 5),
                    $booking->space?->venue?->venue_name ?? 'Unknown venue',
                    $booking->space?->space_number ?? 'Unknown space',
                    $booking->booking_status,
                ),
            ]);

        $borrowings = empty($data['borrowing_date']) ? collect() : BorrowingRequest::query()
            ->where('user_id', $student->user_id)
            ->where(function (Builder $query) use ($data): void {
                $query->whereDate('request_date', $data['borrowing_date'])
                    ->orWhereDate('pickup_at', $data['borrowing_date'])
                    ->orWhereDate('expected_return_at', $data['borrowing_date']);
            })
            ->with(['equipment', 'equipmentReturn'])
            ->orderByDesc('request_id')
            ->limit(50)
            ->get()
            ->map(fn (BorrowingRequest $borrowing): array => [
                'id' => $borrowing->request_id,
                'label' => sprintf(
                    'Borrowing #%d · %s · %s · return due %s · %s%s',
                    $borrowing->request_id,
                    $borrowing->request_date->format('Y-m-d'),
                    $borrowing->equipment?->equipment_name ?? 'Unknown equipment',
                    $borrowing->expected_return_at->format('Y-m-d'),
                    $borrowing->request_status,
                    $borrowing->equipmentReturn
                        ? ' · returned '.$borrowing->equipmentReturn->returned_at->format('Y-m-d').' ('.$borrowing->equipmentReturn->equipment_condition.')'
                        : '',
                ),
            ]);

        return response()->json([
            'bookings' => $bookings,
            'borrowings' => $borrowings,
        ]);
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
        $penalty->update([
            'penalty_status' => 'cleared',
            'resolved_by' => $request->user()->user_id,
            'resolved_at' => now(),
        ]);

        return back()->with('status', 'Penalty marked as cleared.');
    }

    public function waive(Request $request, Penalty $penalty): RedirectResponse
    {
        $penalty->update([
            'penalty_status' => 'waived',
            'resolved_by' => $request->user()->user_id,
            'resolved_at' => now(),
        ]);

        return back()->with('status', 'Penalty marked as waived.');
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

    public function reports(Request $request): View
    {
        $query = $this->reportQuery($request->user());
        $byStatus = (clone $query)
            ->selectRaw('penalty_status, COUNT(*) as total, COALESCE(SUM(fine_amount), 0) as total_fine, COALESCE(SUM(points_assigned), 0) as total_points')
            ->groupBy('penalty_status')
            ->get();

        $byRule = (clone $query)
            ->join('PenaltyRules', 'PenaltyRules.rule_id', '=', 'Penalties.rule_id')
            ->selectRaw('PenaltyRules.rule_id, PenaltyRules.violation_type, COUNT(*) as total, COALESCE(SUM(Penalties.fine_amount), 0) as total_fine, COALESCE(SUM(Penalties.points_assigned), 0) as total_points')
            ->groupBy('PenaltyRules.rule_id', 'PenaltyRules.violation_type')
            ->orderByDesc('total')
            ->get();

        $penalties = $query
            ->with(['user' => fn ($query) => $query->withTrashed(), 'rule'])
            ->orderByDesc('issued_at')
            ->orderByDesc('penalty_id')
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'count' => (clone $query)->count(),
            'active' => (clone $query)->where('penalty_status', 'active')->count(),
            'points' => (clone $query)->sum('points_assigned'),
            'fine' => (clone $query)->sum('fine_amount'),
        ];
        $isStudent = $request->user()->role === User::ROLE_STUDENT;

        return view('module4.admin.reports', compact('byStatus', 'byRule', 'penalties', 'summary', 'isStudent'));
    }

    public function downloadReport(Request $request): StreamedResponse
    {
        $penalties = $this->reportQuery($request->user())
            ->with(['user' => fn ($query) => $query->withTrashed(), 'rule'])
            ->orderByDesc('issued_at')
            ->orderByDesc('penalty_id')
            ->get();

        return response()->streamDownload(function () use ($penalties): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Unable to open the report output stream.');
            }

            fputcsv($stream, [
                'Penalty ID', 'Reference', 'Student', 'Student email', 'Violation',
                'Booking ID', 'Borrowing request ID', 'Status', 'Points', 'Fine (RM)',
                'Issued at', 'Payment due date', 'Restriction until',
            ]);

            foreach ($penalties as $penalty) {
                fputcsv($stream, array_map($this->safeCsvValue(...), [
                    $penalty->penalty_id,
                    $penalty->qr_code,
                    $penalty->user?->full_name,
                    $penalty->user?->email,
                    $penalty->rule?->violation_type,
                    $penalty->booking_id,
                    $penalty->request_id,
                    $penalty->penalty_status,
                    $penalty->points_assigned,
                    $penalty->fine_amount,
                    $penalty->issued_at?->format('Y-m-d H:i:s'),
                    $penalty->payment_due_date?->format('Y-m-d'),
                    $penalty->restriction_until?->format('Y-m-d H:i:s'),
                ]));
            }

            fclose($stream);
        }, 'myfklab-penalty-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function reportQuery(User $user): Builder
    {
        return Penalty::query()
            ->when(
                $user->role === User::ROLE_STUDENT,
                fn (Builder $query) => $query->where('user_id', $user->user_id),
            );
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
