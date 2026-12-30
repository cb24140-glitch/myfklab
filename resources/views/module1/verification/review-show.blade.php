@use('App\Services\Module1\LocalTime')
@use('App\Models\BorrowingVerification', 'Verification')
@use('App\Services\Module1\VerificationSubmissions')

@php
    $student = $verification->student;
    $status = $verification->verification_status;
    $label = fn (string $value) => $value === Verification::STATUS_REJECTED ? 'Not approved' : $value;
@endphp

<x-layouts.workspace :title="'Review: '.($student?->full_name ?? 'Deleted account')" current="verifications" :breadcrumbs="[['label' => 'Verification review', 'url' => route('m1.verifications.index')], ['label' => $student?->full_name ?? 'Deleted account', 'url' => null]]">
    <x-ui.page-header :title="$student?->full_name ?? 'Deleted account'" :description="'Submitted '.LocalTime::format($verification->submitted_at, 'D MMM YYYY, h:mm a')">
        <x-slot:actions>
            <x-ui.badge :status="$status">{{ $label($status) }}</x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
        <div class="grid min-w-0 gap-4 lg:col-span-3 lg:gap-6">
            <x-ui.card title="Documents" description="Open each document and compare it with the student's details.">
                <ul class="grid gap-2">
                    @foreach (VerificationSubmissions::DOCUMENTS as $field => $documentLabel)
                        <li>
                            <a href="{{ route('m1.verifications.document', [$verification, $field]) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-md bg-canvas px-3 py-2.5 transition-colors hover:bg-well">
                                <x-ui.icon name="file-text" :size="18" class="text-ink-faint" />
                                <span class="min-w-0 flex-1 text-sm font-medium">{{ $documentLabel }}</span>
                                <x-ui.icon name="arrow-up-right" :size="16" class="text-ink-faint" />
                                <span class="sr-only">(opens in a new tab)</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Student">
                @if ($student)
                    <dl class="detail-list">
                        <div class="detail-row"><dt>University ID</dt><dd><x-ui.asset-tag>{{ $student->university_id }}</x-ui.asset-tag></dd></div>
                        <div class="detail-row"><dt>Email</dt><dd translate="no">{{ $student->email }}</dd></div>
                        <div class="detail-row"><dt>Academic programme</dt><dd>{{ $student->academic_program ?? 'Not given' }}</dd></div>
                        <div class="detail-row"><dt>Study level</dt><dd>{{ $student->study_level ?? 'Not given' }}</dd></div>
                        <div class="detail-row"><dt>Account</dt><dd><x-ui.badge :status="$student->account_status" /></dd></div>
                    </dl>
                @else
                    <p class="text-sm text-ink-soft">This student's account no longer exists.</p>
                @endif
            </x-ui.card>

            @if ($history->isNotEmpty())
                <x-ui.card title="Earlier submissions" flush>
                    <ul>
                        @foreach ($history as $row)
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-hairline px-5 py-3 first:border-t-0 md:px-6">
                                <a href="{{ route('m1.verifications.show', $row) }}" class="-my-1.5 min-w-0 flex-1 py-1.5 text-sm hover:underline">{{ LocalTime::format($row->submitted_at, 'D MMM YYYY') }}</a>
                                <x-ui.badge :status="$row->verification_status">{{ $label($row->verification_status) }}</x-ui.badge>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>

        <x-ui.card class="lg:col-span-2" title="Decision">
            @if ($status === Verification::STATUS_PENDING && $blocker)
                <p class="text-sm text-ink-soft">This submission can no longer be reviewed. {{ $blocker }}</p>
                <p class="mt-2 text-xs text-ink-faint">It stays in the student's history{{ $student && ! $student->trashed() ? ', and returns to the review queue if the account becomes an approved Student account again' : '' }}.</p>
            @elseif ($status === Verification::STATUS_PENDING)
                <form method="POST" class="grid gap-4" novalidate>
                    @csrf
                    <x-ui.field label="Remarks for the student" for="review_remarks" hint="Needed if you do not approve, so the student knows what to fix. The student sees these remarks." :error="$errors->first('review_remarks')">
                        <textarea name="review_remarks" id="review_remarks" maxlength="1000" class="input" @if ($errors->has('review_remarks')) aria-invalid="true" aria-describedby="review_remarks-error" @else aria-describedby="review_remarks-hint" @endif>{{ old('review_remarks') }}</textarea>
                    </x-ui.field>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" icon="check" formaction="{{ route('m1.verifications.approve', $verification) }}">Approve</x-ui.button>
                        <x-ui.button type="submit" variant="secondary" formaction="{{ route('m1.verifications.reject', $verification) }}">Do not approve</x-ui.button>
                    </div>
                </form>
            @else
                <p class="text-sm text-ink-soft">
                    {{ $label($status) }} {{ $verification->reviewer ? 'by '.$verification->reviewer->full_name : '' }}
                    on <time datetime="{{ $verification->reviewed_at?->toIso8601String() }}">{{ LocalTime::format($verification->reviewed_at, 'D MMM YYYY, h:mm a') }}</time>.
                </p>
                @if ($verification->review_remarks)
                    <figure class="mt-3 rounded-md bg-well px-4 py-3">
                        <figcaption class="text-xs font-medium text-ink-faint">Remarks</figcaption>
                        <blockquote class="mt-1 whitespace-pre-line text-sm text-ink">{{ $verification->review_remarks }}</blockquote>
                    </figure>
                @endif
            @endif
        </x-ui.card>
    </div>
</x-layouts.workspace>
