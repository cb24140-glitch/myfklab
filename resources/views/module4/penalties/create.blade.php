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

            <section class="sm:col-span-2 rounded-xl border border-line p-4 md:p-5" aria-labelledby="related-record-heading">
                <h2 id="related-record-heading" class="text-sm font-semibold">Link the related lab activity (optional)</h2>
                <p class="mt-1 text-sm text-ink-faint">Choose the student first, then search by booking date or borrowing request, pickup, or expected return date. A penalty can be linked to one record.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Booking date" for="booking_lookup_date">
                        <x-ui.input name="booking_lookup_date" id="booking_lookup_date" type="date" />
                    </x-ui.field>
                    <x-ui.field label="Borrowing / pickup / due date" for="borrowing_lookup_date">
                        <x-ui.input name="borrowing_lookup_date" id="borrowing_lookup_date" type="date" />
                    </x-ui.field>
                    <div class="sm:col-span-2">
                        <x-ui.button type="button" variant="secondary" icon="search" id="find-related-records">Find related activity</x-ui.button>
                        <p id="related-record-message" class="mt-2 text-sm text-ink-faint" role="status" aria-live="polite">Set either date to search for this student's existing records.</p>
                    </div>

                    <x-ui.field label="Matching slot booking" for="booking_id" :error="$errors->first('booking_id')">
                        <select name="booking_id" id="booking_id" class="input">
                            <option value="{{ old('booking_id') }}">{{ old('booking_id') ? 'Selected booking #'.old('booking_id') : 'No booking linked' }}</option>
                        </select>
                    </x-ui.field>

                    <x-ui.field label="Matching borrowing request" for="request_id" :error="$errors->first('request_id')">
                        <select name="request_id" id="request_id" class="input">
                            <option value="{{ old('request_id') }}">{{ old('request_id') ? 'Selected borrowing #'.old('request_id') : 'No borrowing linked' }}</option>
                        </select>
                    </x-ui.field>
                </div>
            </section>

            <div class="flex gap-2 sm:col-span-2 pt-2">
                <x-ui.button type="submit" icon="check">Issue penalty</x-ui.button>
                <x-ui.button variant="ghost" :href="route('m4.penalties.index')">Cancel</x-ui.button>
            </div>
        </form>
    </section>

    <script>
        (() => {
            const form = document.querySelector('form[action="{{ route('m4.penalties.store') }}"]');
            if (!form) return;

            const student = form.querySelector('#user_id');
            const bookingDate = form.querySelector('#booking_lookup_date');
            const borrowingDate = form.querySelector('#borrowing_lookup_date');
            const booking = form.querySelector('#booking_id');
            const borrowing = form.querySelector('#request_id');
            const button = form.querySelector('#find-related-records');
            const message = form.querySelector('#related-record-message');
            const lookupUrl = @json(route('m4.penalties.related-records'));

            const resetSelect = (select, label) => {
                select.replaceChildren(new Option(label, ''));
            };
            const fillSelect = (select, label, records) => {
                resetSelect(select, label);
                records.forEach((record) => select.add(new Option(record.label, record.id)));
            };

            student.addEventListener('change', () => {
                booking.value = '';
                borrowing.value = '';
                resetSelect(booking, 'No booking linked');
                resetSelect(borrowing, 'No borrowing linked');
                message.textContent = "Set either date to search for this student's existing records.";
            });

            booking.addEventListener('change', () => {
                if (booking.value) {
                    borrowing.value = '';
                    borrowing.selectedIndex = 0;
                }
            });
            borrowing.addEventListener('change', () => {
                if (borrowing.value) {
                    booking.value = '';
                    booking.selectedIndex = 0;
                }
            });

            button.addEventListener('click', async () => {
                if (!student.value) {
                    message.textContent = 'Select a student before searching.';
                    return;
                }
                if (!bookingDate.value && !borrowingDate.value) {
                    message.textContent = 'Enter a booking date or borrowing request date to search.';
                    return;
                }

                button.disabled = true;
                message.textContent = 'Searching records…';
                const url = new URL(lookupUrl, window.location.origin);
                url.searchParams.set('user_id', student.value);
                if (bookingDate.value) url.searchParams.set('booking_date', bookingDate.value);
                if (borrowingDate.value) url.searchParams.set('borrowing_date', borrowingDate.value);

                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    const result = await response.json();
                    if (!response.ok) {
                        throw new Error(result.message || 'Could not search those records.');
                    }

                    fillSelect(booking, 'No booking linked', result.bookings || []);
                    fillSelect(borrowing, 'No borrowing linked', result.borrowings || []);
                    const count = (result.bookings || []).length + (result.borrowings || []).length;
                    message.textContent = count
                        ? `${count} matching record${count === 1 ? '' : 's'} found. Choose at most one to link.`
                        : 'No matching records found for the selected student and date.';
                } catch (error) {
                    message.textContent = error.message || 'Could not search those records. Please try again.';
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
</x-layouts.workspace>
