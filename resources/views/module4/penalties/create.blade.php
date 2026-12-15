<x-layouts.workspace title="Issue penalty" current="penalties">
    <x-ui.page-header title="Issue penalty" description="Select a student and violation rule. Leave points, fine, or dates blank to use the rule defaults.">
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="arrow-left" :href="route('m4.penalties.index')">Back to penalties</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="card p-5 md:p-6" aria-label="Issue penalty form">
        <form method="POST" action="{{ route('m4.penalties.store') }}" class="grid gap-4 sm:grid-cols-2">
            @csrf

            <x-ui.field label="Student" for="user_id" :error="$errors->first('user_id')">
                <select name="user_id" id="user_id" class="input" required>
                    <option value="">Select student</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->user_id }}" @selected((string) old('user_id') === (string) $student->user_id)>
                            {{ $student->full_name }} ({{ $student->email }})
                        </option>
                    @endforeach
                </select>
            </x-ui.field>

            <x-ui.field label="Violation rule" for="rule_id" :error="$errors->first('rule_id')">
                <select name="rule_id" id="rule_id" class="input" required>
                    <option value="">Select rule</option>
                    @foreach ($rules as $rule)
                        <option value="{{ $rule->rule_id }}" @selected((string) old('rule_id') === (string) $rule->rule_id)>
                            {{ $rule->violation_type }} ({{ $rule->default_penalty_points }} pts / RM {{ number_format((float) $rule->default_fine_amount, 2) }})
                        </option>
                    @endforeach
                </select>
            </x-ui.field>

            <x-ui.field label="Penalty points (optional override)" for="points_assigned" :error="$errors->first('points_assigned')">
                <x-ui.input name="points_assigned" id="points_assigned" type="number" min="0" :value="old('points_assigned')" placeholder="Uses rule default" />
            </x-ui.field>

            <x-ui.field label="Fine amount in RM (optional override)" for="fine_amount" :error="$errors->first('fine_amount')">
                <x-ui.input name="fine_amount" id="fine_amount" type="number" step="0.01" min="0" :value="old('fine_amount')" placeholder="Uses rule default" />
            </x-ui.field>

            <x-ui.field label="Payment due date (optional)" for="payment_due_date" :error="$errors->first('payment_due_date')">
                <x-ui.input name="payment_due_date" id="payment_due_date" type="date" :value="old('payment_due_date')" />
            </x-ui.field>

            <x-ui.field label="Restriction until (optional)" for="restriction_until" :error="$errors->first('restriction_until')">
                <x-ui.input name="restriction_until" id="restriction_until" type="datetime-local" :value="old('restriction_until')" />
            </x-ui.field>

            <x-ui.field label="Related slot booking ID (optional)" for="booking_id" :error="$errors->first('booking_id')">
                <x-ui.input name="booking_id" id="booking_id" type="number" min="1" :value="old('booking_id')" />
            </x-ui.field>

            <x-ui.field label="Related borrowing request ID (optional)" for="request_id" :error="$errors->first('request_id')">
                <x-ui.input name="request_id" id="request_id" type="number" min="1" :value="old('request_id')" />
            </x-ui.field>

            <div class="flex gap-2 sm:col-span-2 pt-2">
                <x-ui.button type="submit" icon="check">Issue penalty</x-ui.button>
                <x-ui.button variant="ghost" :href="route('m4.penalties.index')">Cancel</x-ui.button>
            </div>
        </form>
    </section>
</x-layouts.workspace>
