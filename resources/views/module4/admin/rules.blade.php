<x-layouts.workspace title="Penalty rules" current="penalty-rules">
    <x-ui.page-header title="Penalty rules" description="Configure default penalty points, fine amounts, and suspension days per violation type." />

    @if (session('status'))
        <div class="card mb-4 px-5 py-3.5 text-sm">{{ session('status') }}</div>
    @endif

    <section class="card mb-6 p-5 md:p-6" aria-label="Add penalty rule">
        <h2 class="text-base font-semibold">Add new penalty rule</h2>
        <form method="POST" action="{{ route('m4.admin.rules.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf

            <x-ui.field label="Violation type" for="violation_type" class="sm:col-span-2" :error="$errors->first('violation_type')">
                <x-ui.input name="violation_type" id="violation_type" maxlength="50" :value="old('violation_type')" required placeholder="e.g. Late equipment return" />
            </x-ui.field>

            <x-ui.field label="Default points" for="default_penalty_points" :error="$errors->first('default_penalty_points')">
                <x-ui.input name="default_penalty_points" id="default_penalty_points" type="number" min="0" :value="old('default_penalty_points', 0)" required />
            </x-ui.field>

            <x-ui.field label="Default fine (RM)" for="default_fine_amount" :error="$errors->first('default_fine_amount')">
                <x-ui.input name="default_fine_amount" id="default_fine_amount" type="number" step="0.01" min="0" :value="old('default_fine_amount', '0.00')" required />
            </x-ui.field>

            <x-ui.field label="Suspension days" for="suspension_days" :error="$errors->first('suspension_days')">
                <x-ui.input name="suspension_days" id="suspension_days" type="number" min="0" :value="old('suspension_days', 0)" required />
            </x-ui.field>

            <x-ui.field label="Description (optional)" for="description" class="sm:col-span-2 lg:col-span-3" :error="$errors->first('description')">
                <x-ui.input name="description" id="description" :value="old('description')" placeholder="Short explanation of when this rule applies" />
            </x-ui.field>

            <div class="sm:col-span-2 lg:col-span-4">
                <x-ui.button type="submit" icon="plus">Create rule</x-ui.button>
            </div>
        </form>
    </section>

    <section class="card" aria-label="Configured penalty rules">
        @if ($rules->isEmpty())
            <x-ui.empty-state icon="file-text" :heading-level="2" title="No penalty rules yet">
                Create your first rule above before issuing penalties.
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Violation type</th>
                            <th scope="col">Points</th>
                            <th scope="col">Fine (RM)</th>
                            <th scope="col">Suspension</th>
                            <th scope="col" class="hidden md:table-cell">Issued count</th>
                            <th scope="col">Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rules as $rule)
                            <tr>
                                <td data-stack="main">
                                    <div class="font-medium">{{ $rule->violation_type }}</div>
                                    @if ($rule->description)
                                        <span class="block text-xs text-ink-faint">{{ $rule->description }}</span>
                                    @endif
                                </td>
                                <td class="num">{{ $rule->default_penalty_points }}</td>
                                <td class="num">{{ number_format((float) $rule->default_fine_amount, 2) }}</td>
                                <td class="num">{{ $rule->suspension_days }}d</td>
                                <td class="cell-muted num hidden md:table-cell">{{ $rule->penalties_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('m4.admin.rules.update', $rule) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="violation_type" value="{{ $rule->violation_type }}">
                                        <input type="hidden" name="description" value="{{ $rule->description }}">
                                        <input type="number" name="default_penalty_points" min="0" value="{{ $rule->default_penalty_points }}" class="input w-20" aria-label="Points">
                                        <input type="number" name="default_fine_amount" step="0.01" min="0" value="{{ $rule->default_fine_amount }}" class="input w-24" aria-label="Fine">
                                        <input type="number" name="suspension_days" min="0" value="{{ $rule->suspension_days }}" class="input w-20" aria-label="Suspension days">
                                        <x-ui.button type="submit" size="sm" variant="secondary">Save</x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.workspace>