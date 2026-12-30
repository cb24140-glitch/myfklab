@use('App\Services\Module1\LocalTime')
@use('App\Models\BorrowingVerification', 'Verification')
@use('App\Services\Module1\VerificationSubmissions')

@php
    $current = $submissions->first();
    $label = fn (string $status) => $status === Verification::STATUS_REJECTED ? 'Not approved' : $status;
@endphp

<x-layouts.workspace title="Borrowing verification" current="verification">
    <x-ui.page-header title="Borrowing verification" :description="$eligibilityMessage" />

    <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
        <x-ui.card class="lg:col-span-3" title="Current submission" :description="$current ? 'Submitted '.LocalTime::format($current->submitted_at, 'D MMM YYYY, h:mm a') : null">
            @if ($current)
                <x-slot:actions>
                    <x-ui.badge :status="$current->verification_status">{{ $label($current->verification_status) }}</x-ui.badge>
                </x-slot:actions>

                <ul class="grid gap-2">
                    @foreach (VerificationSubmissions::DOCUMENTS as $field => $documentLabel)
                        <li>
                            <a href="{{ route('m1.verification.document', [$current, $field]) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-md bg-canvas px-3 py-2.5 transition-colors hover:bg-well">
                                <x-ui.icon name="file-text" :size="18" class="text-ink-faint" />
                                <span class="min-w-0 flex-1 text-sm font-medium">{{ $documentLabel }}</span>
                                <x-ui.icon name="arrow-up-right" :size="16" class="text-ink-faint" />
                                <span class="sr-only">(opens in a new tab)</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($current->reviewed_at)
                    <p class="mt-4 text-sm text-ink-soft">
                        Reviewed {{ $current->reviewer ? 'by '.$current->reviewer->full_name : '' }} on {{ LocalTime::format($current->reviewed_at, 'D MMM YYYY') }}.
                    </p>
                @endif
                @if ($current->review_remarks)
                    <figure class="mt-3 rounded-md bg-well px-4 py-3">
                        <figcaption class="text-xs font-medium text-ink-faint">Remarks</figcaption>
                        <blockquote class="mt-1 whitespace-pre-line text-sm text-ink">{{ $current->review_remarks }}</blockquote>
                    </figure>
                @endif
            @else
                <x-ui.empty-state icon="shield-check" title="No documents submitted yet">
                    Lab Technical Staff check your student ID card and course enrolment slip before you can borrow equipment.
                </x-ui.empty-state>
            @endif
        </x-ui.card>

        <x-ui.card class="lg:col-span-2" :title="$current ? 'Submit new documents' : 'Submit documents'">
            @if ($canSubmit)
                <form method="POST" action="{{ route('m1.verification.store') }}" enctype="multipart/form-data" class="grid gap-4" novalidate>
                    @csrf
                    <x-ui.field label="Student ID card" for="student_id_document" hint="PDF, JPG or PNG, up to 5 MB." :error="$errors->first('student_id_document')">
                        <input type="file" name="student_id_document" id="student_id_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="input" required data-max-kb="5120" data-type-message="Upload a PDF, JPG or PNG file." data-size-message="Upload a file of 5 MB or less." @if ($errors->has('student_id_document')) aria-invalid="true" aria-describedby="student_id_document-error" @else aria-describedby="student_id_document-hint" @endif>
                    </x-ui.field>
                    <x-ui.field label="Course enrolment slip" for="course_enrollment_document" hint="For the current semester. PDF, JPG or PNG, up to 5 MB." :error="$errors->first('course_enrollment_document')">
                        <input type="file" name="course_enrollment_document" id="course_enrollment_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="input" required data-max-kb="5120" data-type-message="Upload a PDF, JPG or PNG file." data-size-message="Upload a file of 5 MB or less." @if ($errors->has('course_enrollment_document')) aria-invalid="true" aria-describedby="course_enrollment_document-error" @else aria-describedby="course_enrollment_document-hint" @endif>
                    </x-ui.field>
                    @if ($errors->hasAny(['student_id_document', 'course_enrollment_document']))
                        <p class="text-xs text-ink-faint">Files are not kept after a problem, so choose both files again.</p>
                    @endif
                    <x-ui.button type="submit" icon="upload">Submit for review</x-ui.button>
                </form>
            @elseif ($current?->verification_status === Verification::STATUS_PENDING)
                <p class="text-sm text-ink-soft">You can submit new documents if this submission is not approved.</p>
            @else
                <p class="text-sm text-ink-soft">Your verification is approved. There is nothing more to submit.</p>
            @endif
        </x-ui.card>
    </div>

    @if ($submissions->count() > 1)
        <x-ui.card class="mt-4 lg:mt-6" title="Earlier submissions" flush>
            <div class="table-wrap pb-2">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Submitted</th>
                            <th scope="col">Status</th>
                            <th scope="col">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($submissions->skip(1) as $row)
                            <tr>
                                <td class="whitespace-nowrap" data-stack="main">{{ LocalTime::format($row->submitted_at, 'D MMM YYYY, h:mm a') }}</td>
                                <td data-stack="status"><x-ui.badge :status="$row->verification_status">{{ $label($row->verification_status) }}</x-ui.badge></td>
                                <td class="cell-muted min-w-56" data-stack="meta">{{ $row->review_remarks ?? 'No remarks' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</x-layouts.workspace>
