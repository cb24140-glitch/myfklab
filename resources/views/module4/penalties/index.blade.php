@use('App\Models\Penalty')

@php
    $filtered = filled($filters['q']) || $filters['status'] !== '' || $filters['rule'] !== '';
@endphp

<x-layouts.workspace title="Penalties" current="penalties">
    <x-ui.page-header title="Penalties" :description="trans_choice('{0} No penalty records have been logged yet.|{1} 1 penalty record is stored in the register.|[2,*] :count penalty records are stored in the register.', $total)">
        <x-slot:actions>
            <x-ui.button icon="plus" :href="route('m4.penalties.create')">Issue penalty</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <div class="card mb-4 px-5 py-3.5 text-sm">{{ session('status') }}</div>
    @endif

    <section class="card" aria-label="Penalty register">
        <form method="GET" action="{{ route('m4.penalties.index') }}" class="grid gap-3 px-5 pb-4 pt-5 sm:grid-cols-2 md:px-6 lg:flex lg:flex-wrap lg:items-end" role="search">
            <x-ui.field label="Search" for="penalty-search" class="lg:w-72">
                <x-ui.input name="q" id="penalty-search" type="search" icon="search" :value="$filters['q']" placeholder="QR code, student, email or rule" autocomplete="off" spellcheck="false" />
            </x-ui.field>
            <x-ui.field label="Status" for="penalty-status" class="lg:w-44">
                <select name="status" id="penalty-status" class="input">
                    <option value="">All</option>
                    @foreach (Penalty::STATUSES as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field label="Rule" for="penalty-rule" class="lg:w-56">
                <select name="rule" id="penalty-rule" class="input">
                    <option value="">All rules</option>
                    @foreach ($rules as $rule)
                        <option value="{{ $rule->rule_id }}" @selected((string) $filters['rule'] === (string) $rule->rule_id)>{{ $rule->violation_type }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <x-ui.button type="submit" variant="secondary" icon="search">Apply</x-ui.button>
                @if ($filtered)
                    <x-ui.button variant="ghost" :href="route('m4.penalties.index')">Clear</x-ui.button>
                @endif
            </div>
        </form>

        @if ($penalties->isEmpty())
            <x-ui.empty-state icon="alert" :heading-level="2" :title="$filtered ? 'No penalties match' : 'No penalties recorded yet'">
                {{ $filtered ? 'Try another search term or filter, or clear the filters.' : 'Issue a penalty when a violation rule is triggered.' }}
                @unless ($filtered)
                    <x-slot:action>
                        <x-ui.button size="sm" icon="plus" :href="route('m4.penalties.create')">Issue penalty</x-ui.button>
                    </x-slot:action>
                @endunless
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Student</th>
                            <th scope="col" class="hidden md:table-cell">Rule</th>
                            <th scope="col" class="hidden lg:table-cell">Fine (RM)</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="hidden xl:table-cell">ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penalties as $penalty)
                            <tr>
                                <td data-stack="tag"><x-ui.asset-tag label="Penalty QR">{{ $penalty->qr_code ?? ('PEN-' . $penalty->penalty_id) }}</x-ui.asset-tag></td>
                                <td data-stack="main">
                                    <a href="{{ route('m4.penalties.show', $penalty) }}" class="font-medium hover:underline">{{ $penalty->user?->full_name ?? 'Unknown User' }}</a>
                                    <span class="block text-xs text-ink-faint md:hidden">{{ $penalty->rule?->violation_type }}</span>
                                </td>
                                <td class="cell-muted hidden md:table-cell">{{ $penalty->rule?->violation_type ?? '—' }}</td>
                                <td class="cell-muted num hidden lg:table-cell">{{ number_format((float) $penalty->fine_amount, 2) }}</td>
                                <td data-stack="status"><x-ui.badge :status="$penalty->penalty_status" /></td>
                                <td class="cell-muted num hidden xl:table-cell">{{ $penalty->penalty_id }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-ui.pagination :paginator="$penalties" noun="penalty" />
    </section>
</x-layouts.workspace>
