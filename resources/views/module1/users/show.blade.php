@use('App\Services\Module1\LocalTime')
@use('App\Models\User')
@php($status = $account->account_status)

<x-layouts.workspace :title="$account->full_name" current="users" :breadcrumbs="[['label' => 'User management', 'url' => route('m1.users.index')], ['label' => $account->full_name, 'url' => null]]">
    <x-ui.page-header :title="$account->full_name" :description="$account->role">
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="user" :href="route('m1.users.edit', $account)">Edit</x-ui.button>
            @unless ($isSelf)
                @if ($status !== User::STATUS_APPROVED)
                    <form method="POST" action="{{ route('m1.users.approve', $account) }}">
                        @csrf
                        <x-ui.button type="submit" icon="check">Approve account</x-ui.button>
                    </form>
                @endif
                @if ($status !== User::STATUS_REJECTED)
                    <form method="POST" action="{{ route('m1.users.reject', $account) }}"
                        data-confirm="{{ $status === User::STATUS_APPROVED ? 'Revoke this approval?' : 'Reject this account?' }}"
                        data-confirm-detail="{{ $account->full_name }} is signed out and cannot sign in unless the account is approved again."
                        data-confirm-action="{{ $status === User::STATUS_APPROVED ? 'Revoke approval' : 'Reject account' }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary">{{ $status === User::STATUS_APPROVED ? 'Revoke approval' : 'Reject account' }}</x-ui.button>
                    </form>
                @endif
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid items-start gap-4 lg:grid-cols-3 lg:gap-6">
        <section class="card card-body" aria-label="Account summary">
            <x-ui.avatar :user="$account" size="xl" loading="eager" :label="$account->profile_image ? 'Photo of '.$account->full_name : null" />
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <x-ui.asset-tag size="lg" label="University ID">{{ $account->university_id }}</x-ui.asset-tag>
                <x-ui.badge :status="$status">{{ $status === User::STATUS_REJECTED ? 'Not approved' : $status }}</x-ui.badge>
            </div>
            <p class="mt-4 text-sm text-ink-soft">
                @if ($account->verified_at)
                    {{ $status === User::STATUS_APPROVED ? 'Approved' : 'Not approved' }}
                    {{ $account->verifier ? 'by '.$account->verifier->full_name : '' }}
                    on <time datetime="{{ $account->verified_at->toIso8601String() }}">{{ LocalTime::format($account->verified_at, 'D MMM YYYY, h:mm a') }}</time>
                @else
                    Waiting for a decision since {{ LocalTime::format($account->created_at, 'D MMM YYYY') }}
                @endif
            </p>
            <p class="mt-1 text-xs text-ink-faint">Only the latest decision is recorded.</p>

            @unless ($isSelf)
                <form method="POST" action="{{ route('m1.users.destroy', $account) }}" class="mt-6 border-t border-hairline pt-4"
                    data-confirm="Delete this account?"
                    data-confirm-detail="{{ $account->full_name }} can no longer sign in. Their records are kept."
                    data-confirm-action="Delete account">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="ghost" size="sm" class="text-bad">Delete account</x-ui.button>
                </form>
            @endunless
        </section>

        <div class="grid min-w-0 gap-4 lg:col-span-2 lg:gap-6">
            <x-ui.card title="Details">
                <dl class="detail-list">
                    <div class="detail-row"><dt>Email</dt><dd translate="no">{{ $account->email }}</dd></div>
                    <div class="detail-row"><dt>Phone number</dt><dd class="num">{{ $account->phone_number ?? 'Not given' }}</dd></div>
                    <div class="detail-row"><dt>Academic programme</dt><dd>{{ $account->academic_program ?? 'Not given' }}</dd></div>
                    <div class="detail-row"><dt>Study level</dt><dd>{{ $account->study_level ?? 'Not given' }}</dd></div>
                    <div class="detail-row"><dt>Registered</dt><dd>{{ LocalTime::format($account->created_at, 'D MMM YYYY') }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Emergency contact">
                @if ($account->emergency_contact_name || $account->emergency_contact_phone)
                    <dl class="detail-list">
                        <div class="detail-row"><dt>Name</dt><dd>{{ $account->emergency_contact_name ?? 'Not given' }}</dd></div>
                        <div class="detail-row"><dt>Phone number</dt><dd class="num">{{ $account->emergency_contact_phone ?? 'Not given' }}</dd></div>
                    </dl>
                @else
                    <p class="text-sm text-ink-soft">No emergency contact recorded.</p>
                @endif
            </x-ui.card>

            {{-- A new account still waiting for approval has nothing to show here until documents are submitted. --}}
            @if ($account->role === User::ROLE_STUDENT && ($verification || $status !== User::STATUS_PENDING))
                <x-ui.card title="Borrowing verification" description="Reviewed by Lab Technical Staff, separately from account approval.">
                    @if ($verification)
                        <p class="flex flex-wrap items-center gap-2 text-sm">
                            <x-ui.badge :status="$verification->verification_status">{{ $verification->verification_status === \App\Models\BorrowingVerification::STATUS_REJECTED ? 'Not approved' : $verification->verification_status }}</x-ui.badge>
                            <span class="text-ink-soft">Latest submission {{ LocalTime::format($verification->submitted_at, 'D MMM YYYY') }}</span>
                        </p>
                    @else
                        <p class="text-sm text-ink-soft">No documents submitted yet.</p>
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.workspace>
