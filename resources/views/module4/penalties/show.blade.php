@use('App\Models\User')

@php
    $isStudent = auth()->user()?->role === User::ROLE_STUDENT;
    $isAdmin = auth()->user()?->role === User::ROLE_SYSTEM_ADMINISTRATOR;
    $backRoute = $isStudent ? route('m4.student.penalties.index') : route('m4.penalties.index');
    $currentNav = $isStudent ? 'my-penalties' : 'penalties';
@endphp

<x-layouts.workspace :title="'Penalty #' . $penalty->penalty_id" :current="$currentNav">
    <x-ui.page-header :title="'Penalty #' . $penalty->penalty_id" :description="$penalty->rule?->violation_type ?? 'Penalty record details'">
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="arrow-left" :href="$backRoute">Back</x-ui.button>
            @if ($isAdmin && $penalty->penalty_status === 'active')
                <form method="POST" action="{{ route('m4.admin.penalties.clear', $penalty) }}" class="inline">
                    @csrf
                    <x-ui.button type="submit" icon="check">Mark cleared</x-ui.button>
                </form>
                <form method="POST" action="{{ route('m4.admin.penalties.waive', $penalty) }}" class="inline">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">Waive</x-ui.button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <div class="card mb-4 px-5 py-3.5 text-sm">{{ session('status') }}</div>
    @endif

    <section class="card p-5 md:p-6" aria-label="Penalty details">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs text-ink-faint">Status</dt>
                <dd class="mt-1"><x-ui.badge :status="$penalty->penalty_status" /></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Reference QR</dt>
                <dd class="mt-1"><x-ui.asset-tag label="Penalty QR">{{ $penalty->qr_code ?? ('PEN-' . $penalty->penalty_id) }}</x-ui.asset-tag></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Student</dt>
                <dd class="mt-1 font-medium">{{ $penalty->user?->full_name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Violation rule</dt>
                <dd class="mt-1 font-medium">{{ $penalty->rule?->violation_type ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Points assigned</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $penalty->points_assigned }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Fine amount</dt>
                <dd class="mt-1 font-medium tabular-nums">RM {{ number_format((float) $penalty->fine_amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Payment due date</dt>
                <dd class="mt-1">{{ $penalty->payment_due_date?->format('Y-m-d') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Restriction until</dt>
                <dd class="mt-1">{{ $penalty->restriction_until?->format('Y-m-d H:i') ?? 'None' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-faint">Issued by</dt>
                <dd class="mt-1">{{ $penalty->issuer?->full_name ?? '—' }} @if($penalty->issued_at) ({{ $penalty->issued_at->format('Y-m-d H:i') }}) @endif</dd>
            </div>
            @if ($penalty->resolved_at)
                <div>
                    <dt class="text-xs text-ink-faint">Resolved by</dt>
                    <dd class="mt-1">{{ $penalty->resolver?->full_name ?? '—' }} ({{ $penalty->resolved_at->format('Y-m-d H:i') }})</dd>
                </div>
            @endif
        </dl>

        @if ($penalty->rule?->description)
            <div class="mt-5 border-t border-line pt-4">
                <h2 class="text-xs font-medium text-ink-faint">Rule description</h2>
                <p class="mt-1 text-sm">{{ $penalty->rule->description }}</p>
            </div>
        @endif
    </section>
</x-layouts.workspace>
