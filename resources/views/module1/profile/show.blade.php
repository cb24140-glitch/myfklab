@use('App\Services\Module1\BorrowingEligibility')
@use('App\Models\BorrowingVerification')

@php
    $details = $errors->getBag('details');
    $passwordErrors = $errors->getBag('password');
    $photoErrors = $errors->getBag('photo');

    $initials = collect(preg_split('/\s+/', trim($user->full_name)))->filter()->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

    // The line under the name: the role, and for students their year, like a professional headline.
    $headline = $isStudent ? collect([$user->role, $user->study_level])->filter()->implode(' · ') : $user->role;

    $verification = match ($eligibility) {
        BorrowingEligibility::ELIGIBLE => ['status' => BorrowingVerification::STATUS_APPROVED, 'text' => 'You can borrow equipment.'],
        BorrowingEligibility::PENDING => ['status' => BorrowingVerification::STATUS_PENDING, 'text' => 'Waiting for review by Lab Technical Staff.'],
        BorrowingEligibility::REJECTED => ['status' => BorrowingVerification::STATUS_REJECTED, 'text' => 'Not approved. You can submit new documents.'],
        BorrowingEligibility::NOT_SUBMITTED => ['status' => null, 'text' => 'Submit your documents before you borrow equipment.'],
        default => null,
    };

    $hasEmergencyContact = filled($user->emergency_contact_name) || filled($user->emergency_contact_phone);
    $photoUrl = \App\Services\Module1\ProfilePhotos::url($user, $user);

    // Server-side errors seed the in-page save, which then reports its own errors without a reload.
    $detailErrors = collect($details->messages())->map(fn (array $messages) => $messages[0])->except('photo')->all();
@endphp

<x-layouts.workspace title="My profile" current="profile">
    <div
        class="profile"
        x-data="profile(@js([
            'editing' => $details->any(),
            'passwordOpen' => $passwordErrors->any(),
            'photoError' => $photoErrors->first('photo') ?: $details->first('photo'),
            'errors' => (object) $detailErrors,
        ]))"
    >
        {{-- Identity --}}
        <header class="page-header profile-hero">
            <div class="profile-avatar-area">
                {{-- Initials sit under the photo, so they show if the photo is missing or fails to load. --}}
                <div
                    class="profile-avatar"
                    role="img"
                    aria-label="{{ $photoUrl ? 'Your profile photo' : 'No profile photo. Your initials show instead' }}"
                    :aria-label="photo.preview ? 'Preview of your new photo' : @js($photoUrl ? 'Your profile photo' : 'No profile photo. Your initials show instead')"
                >
                    <span class="profile-avatar-initials" aria-hidden="true">{{ $initials }}</span>
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="" width="152" height="152" class="profile-avatar-img" data-avatar-img x-show="! photo.preview">
                    @endif
                    <img :src="photo.preview" alt="" width="152" height="152" class="profile-avatar-img" x-show="photo.preview" x-cloak>
                </div>

                <div class="profile-photo-menu" x-data="menu">
                    <button
                        type="button"
                        class="profile-avatar-edit"
                        x-ref="trigger"
                        aria-controls="photo-menu"
                        aria-expanded="false"
                        :aria-expanded="open.toString()"
                        x-on:click="toggle(); confirmRemove = false"
                    >
                        <x-ui.icon name="camera" :size="16" />
                        <span class="sr-only">Change profile photo</span>
                    </button>

                    <div id="photo-menu" class="profile-menu-panel" x-show="open" x-cloak x-transition.origin.top.left.duration.150ms>
                        <div x-show="! confirmRemove">
                            <button type="button" class="menu-item" x-on:click="close(); choosePhoto()">
                                <span class="menu-item-icon"><x-ui.icon name="upload" :size="16" /></span>
                                <span class="grid gap-0.5">
                                    <span class="text-sm">{{ $user->profile_image ? 'Upload a new photo' : 'Upload a photo' }}</span>
                                    <span class="text-xs text-ink-faint">JPG, PNG or WebP, up to 2 MB</span>
                                </span>
                            </button>
                            {{-- Removing saves straight away, so it is not offered while unsaved edits are open. --}}
                            @if ($user->profile_image)
                                <button type="button" class="menu-item" x-show="! editing" x-on:click="confirmRemove = true; $nextTick(() => $refs.keepPhoto.focus())">
                                    <span class="menu-item-icon"><x-ui.icon name="trash" :size="16" /></span>
                                    <span class="text-sm">Remove photo</span>
                                </button>
                            @endif
                        </div>
                        @if ($user->profile_image)
                            <div class="profile-menu-confirm" x-show="confirmRemove" x-cloak>
                                <p class="text-sm font-medium">Remove your photo?</p>
                                <p class="text-xs text-ink-soft">Your initials will show in its place.</p>
                                <div class="mt-3 flex gap-2">
                                    <button type="button" class="btn btn-danger btn-sm" x-on:click="removePhoto()">Remove</button>
                                    <button type="button" class="btn btn-ghost btn-sm" x-ref="keepPhoto" x-on:click="confirmRemove = false">Keep photo</button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('m1.profile.photo.update') }}" enctype="multipart/form-data" x-ref="photoForm" class="sr-only">
                    @csrf
                    <label for="photo">Profile photo</label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" tabindex="-1" x-ref="photoInput" x-on:change="photoChosen($event)">
                </form>
                @if ($user->profile_image)
                    <form method="POST" action="{{ route('m1.profile.photo.destroy') }}" x-ref="removePhotoForm" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>

            <div class="profile-ident">
                <h1 class="page-title profile-name">{{ $user->full_name }}</h1>
                <p class="profile-headline">{{ $headline }}</p>
                @if ($isStudent && filled($user->academic_program))
                    <p class="profile-programme">{{ $user->academic_program }}</p>
                @endif
            </div>

            <div class="profile-meta">
                <x-ui.asset-tag size="lg" label="University ID">{{ $user->university_id }}</x-ui.asset-tag>
                <x-ui.badge :status="$user->account_status">
                    <span class="sr-only">Account </span>{{ $user->account_status }}
                </x-ui.badge>
            </div>

            <div class="profile-actions">
                <button type="button" class="btn btn-secondary" x-ref="editButton" x-show="! editing" x-on:click="startEditing()">
                    <x-ui.icon name="pencil" :size="18" />
                    <span>Edit profile</span>
                </button>
            </div>

            {{-- A chosen photo is only previewed. Outside editing it is saved on its own; while editing, with the other changes. --}}
            <div class="profile-photo-status" x-show="photo.preview || photo.error" x-cloak>
                <p class="profile-photo-error" role="alert" x-show="photo.error">
                    <x-ui.icon name="alert" :size="16" />
                    <span x-text="photo.error"></span>
                </p>
                <div class="profile-photo-pending" x-show="photo.preview">
                    <p class="min-w-0 text-sm">
                        <span class="font-medium">New photo selected</span>
                        <span class="block text-xs text-ink-soft" x-text="editing ? 'It is saved with your other changes when you select Save changes.' : 'Save photo changes only your photo. Nothing else on your profile changes.'"></span>
                    </p>
                    <div class="flex shrink-0 gap-2">
                        <button type="button" class="btn btn-ghost btn-sm" x-on:click="clearPhoto()">Cancel</button>
                        <button type="button" class="btn btn-primary btn-sm" x-show="! editing" x-on:click="savePhotoNow()" :data-loading="saving || null" :aria-busy="saving.toString()">
                            <span>Save photo</span>
                            <x-ui.icon name="spinner" :size="16" class="btn-spinner" x-show="saving" x-cloak />
                        </button>
                    </div>
                </div>
            </div>
        </header>

        {{-- Details: read first, editable in place --}}
        <form method="POST" action="{{ route('m1.profile.update') }}" enctype="multipart/form-data" x-ref="detailsForm" novalidate x-on:submit.prevent="saveChanges()">
            @csrf
            @method('PATCH')

            <div class="profile-form-error" role="alert" x-show="editing && errors.form" @unless ($details->has('form')) x-cloak @endunless>
                <x-ui.notice tone="bad" icon="alert"><span x-text="errors.form">{{ $details->first('form') }}</span></x-ui.notice>
            </div>

            <section class="profile-section" aria-labelledby="personal-title">
                <div class="profile-section-head">
                    <h2 id="personal-title" class="profile-section-title">Personal information</h2>
                    <p class="profile-section-desc">How the lab team identifies and reaches you.</p>
                </div>
                <div class="min-w-0">
                    <dl class="profile-rows">
                        <div class="profile-row">
                            <dt class="profile-row-label">Full name</dt>
                            <dd class="profile-row-value"><span>{{ $user->full_name }}</span><x-ui.icon name="lock" :size="14" class="profile-lock" x-show="editing" x-cloak /></dd>
                        </div>
                        <div class="profile-row">
                            <dt class="profile-row-label">University ID</dt>
                            <dd class="profile-row-value"><x-ui.asset-tag>{{ $user->university_id }}</x-ui.asset-tag><x-ui.icon name="lock" :size="14" class="profile-lock" x-show="editing" x-cloak /></dd>
                        </div>
                        <div class="profile-row">
                            <dt class="profile-row-label">Email</dt>
                            <dd class="profile-row-value"><span translate="no">{{ $user->email }}</span><x-ui.icon name="lock" :size="14" class="profile-lock" x-show="editing" x-cloak /></dd>
                        </div>
                        @include('module1.profile.partials.editable-row', [
                            'bag' => $details, 'name' => 'phone_number', 'label' => 'Phone number', 'first' => true,
                            'input' => ['type' => 'tel', 'maxlength' => 20, 'autocomplete' => 'tel', 'inputmode' => 'tel', 'placeholder' => 'For example, 012-3456789'],
                        ])
                    </dl>
                    <p class="profile-locked-note" x-show="editing" x-cloak>
                        <x-ui.icon name="lock" :size="14" />
                        <span>Your name, University ID and email are managed by a System Administrator. Ask one if they need to change.</span>
                    </p>
                </div>
            </section>

            @if ($isStudent)
                <section class="profile-section" aria-labelledby="academic-title">
                    <div class="profile-section-head">
                        <h2 id="academic-title" class="profile-section-title">Academic information</h2>
                        <p class="profile-section-desc">Your studies at the Faculty of Computing labs.</p>
                    </div>
                    <dl class="profile-rows">
                        @include('module1.profile.partials.editable-row', [
                            'bag' => $details, 'name' => 'academic_program', 'label' => 'Programme',
                            'input' => ['maxlength' => 100, 'placeholder' => 'For example, Bachelor of Computer Science (Software Engineering)'],
                        ])
                        @include('module1.profile.partials.editable-row', [
                            'bag' => $details, 'name' => 'study_level', 'label' => 'Study level',
                            'input' => ['maxlength' => 30, 'placeholder' => 'For example, Year 2'],
                        ])
                        @if ($verification)
                            <div class="profile-row">
                                <dt class="profile-row-label">Borrowing verification</dt>
                                <dd class="profile-row-value profile-verification">
                                    <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <x-ui.badge :status="$verification['status']">{{ $verification['status'] ?? 'Not submitted' }}</x-ui.badge>
                                        <span class="text-sm text-ink-soft">{{ $verification['text'] }}</span>
                                    </span>
                                    <a href="{{ route('m1.verification.index') }}" class="profile-link" x-show="! editing">
                                        {{ $eligibility === BorrowingEligibility::ELIGIBLE || $eligibility === BorrowingEligibility::PENDING ? 'View verification' : 'Submit documents' }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                    </dl>
                </section>
            @endif

            <section class="profile-section" aria-labelledby="emergency-title">
                <div class="profile-section-head">
                    <h2 id="emergency-title" class="profile-section-title">Emergency contact</h2>
                    <p class="profile-section-desc">Someone the lab team can call if something happens to you in the labs.</p>
                </div>
                <div class="min-w-0">
                    @unless ($hasEmergencyContact)
                        <div class="profile-empty-block" x-show="! editing">
                            <p class="text-sm text-ink-soft">You have not added an emergency contact.</p>
                            <button type="button" class="btn btn-secondary btn-sm" x-on:click="startEditing('emergency_contact_name')">
                                <x-ui.icon name="plus" :size="16" />
                                <span>Add emergency contact</span>
                            </button>
                        </div>
                    @endunless
                    <dl class="profile-rows" @unless ($hasEmergencyContact) x-show="editing" x-cloak @endunless>
                        @include('module1.profile.partials.editable-row', [
                            'bag' => $details, 'name' => 'emergency_contact_name', 'label' => 'Name',
                            'input' => ['maxlength' => 150, 'autocomplete' => 'off'],
                        ])
                        @include('module1.profile.partials.editable-row', [
                            'bag' => $details, 'name' => 'emergency_contact_phone', 'label' => 'Phone number',
                            'input' => ['type' => 'tel', 'maxlength' => 20, 'autocomplete' => 'off', 'inputmode' => 'tel'],
                        ])
                    </dl>
                </div>
            </section>

            <div class="profile-editbar" x-show="editing" x-cloak x-transition.opacity.duration.150ms role="region" aria-label="Save or cancel your changes">
                <p class="profile-editbar-text">
                    <span class="profile-editbar-dot" :class="dirty && 'is-dirty'" aria-hidden="true"></span>
                    <span x-text="dirty || photo.preview ? 'You have unsaved changes' : 'Editing your profile'"></span>
                </p>
                <div class="profile-editbar-actions">
                    <button type="button" class="btn btn-ghost" x-on:click="cancelEditing()">Cancel</button>
                    <button type="submit" class="btn btn-primary" :data-loading="saving || null" :aria-busy="saving.toString()">
                        <x-ui.icon name="check" :size="18" />
                        <span>Save changes</span>
                        <x-ui.icon name="spinner" :size="16" class="btn-spinner" x-show="saving" x-cloak />
                    </button>
                </div>
            </div>
        </form>

        {{-- Password and security: separate from Edit profile --}}
        <section class="profile-section" id="security" aria-labelledby="security-title">
            <div class="profile-section-head">
                <h2 id="security-title" class="profile-section-title">Password &amp; security</h2>
                <p class="profile-section-desc">You sign in with your University ID or email and this password.</p>
            </div>

            <div class="min-w-0">
                <div class="profile-security-row" x-show="! passwordOpen">
                    <div class="min-w-0">
                        <p class="font-medium">Password</p>
                        <p class="mt-0.5 text-sm text-ink-soft">Changing it signs you out of MyFKLab on your other devices.</p>
                    </div>
                    <button type="button" class="btn btn-secondary" x-ref="passwordButton" x-on:click="openPassword()">Change password</button>
                </div>

                <form method="POST" action="{{ route('m1.profile.password') }}" class="profile-password-form" x-ref="passwordForm" x-show="passwordOpen" x-cloak novalidate x-on:submit="saving = true">
                    @csrf
                    @method('PUT')
                    {{-- Tells password managers which saved sign-in to update. No name, so it is never sent; hidden, so not focusable or announced. --}}
                    <input type="text" autocomplete="username" value="{{ $user->university_id }}" hidden readonly>

                    @foreach ([
                        ['current_password', 'Current password', 'current-password'],
                        ['password', 'New password', 'new-password'],
                        ['password_confirmation', 'Confirm new password', 'new-password'],
                    ] as [$field, $label, $autocomplete])
                        @php($fieldError = $passwordErrors->first($field))
                        <x-ui.field :label="$label" :for="$field" :error="$fieldError">
                            <div class="profile-password-input" x-data="{ shown: false }">
                                <input
                                    type="password"
                                    :type="shown ? 'text' : 'password'"
                                    name="{{ $field }}"
                                    id="{{ $field }}"
                                    class="input"
                                    autocomplete="{{ $autocomplete }}"
                                    required
                                    @if ($field !== 'current_password') maxlength="72" @endif
                                    @if ($field === 'password') x-model="password.value" aria-describedby="{{ $fieldError ? 'password-error ' : '' }}password-requirements" @endif
                                    @if ($field === 'password_confirmation') x-model="password.confirmation" @endif
                                    @if ($fieldError) aria-invalid="true" @if ($field !== 'password') aria-describedby="{{ $field }}-error" @endif @endif
                                >
                                <button type="button" class="profile-password-toggle" x-on:click="shown = ! shown" :aria-pressed="shown.toString()" aria-pressed="false">
                                    <x-ui.icon name="eye" :size="18" x-show="! shown" />
                                    <x-ui.icon name="eye-off" :size="18" x-show="shown" x-cloak />
                                    <span class="sr-only" x-text="shown ? 'Hide {{ mb_strtolower($label) }}' : 'Show {{ mb_strtolower($label) }}'">Show {{ mb_strtolower($label) }}</span>
                                </button>
                            </div>
                        </x-ui.field>

                        @if ($field === 'password')
                            <ul id="password-requirements" class="profile-requirements" aria-label="Password requirements">
                                <li :class="passwordLongEnough && 'is-met'">
                                    <span class="profile-requirement-mark" aria-hidden="true"><x-ui.icon name="check" :size="12" /></span>
                                    <span>At least 8 characters</span>
                                    <span class="sr-only" x-text="passwordLongEnough ? '(met)' : '(not met)'"></span>
                                </li>
                                <li :class="passwordShortEnough && 'is-met'">
                                    <span class="profile-requirement-mark" aria-hidden="true"><x-ui.icon name="check" :size="12" /></span>
                                    <span>No longer than 72 characters (accented letters, symbols and emoji count as more than one)</span>
                                    <span class="sr-only" x-text="passwordShortEnough ? '(met)' : '(not met)'"></span>
                                </li>
                                <li :class="passwordsMatch && 'is-met'">
                                    <span class="profile-requirement-mark" aria-hidden="true"><x-ui.icon name="check" :size="12" /></span>
                                    <span>Both new passwords match</span>
                                    <span class="sr-only" x-text="passwordsMatch ? '(met)' : '(not met)'"></span>
                                </li>
                            </ul>
                        @endif
                    @endforeach

                    <div class="profile-password-actions">
                        <button type="button" class="btn btn-ghost" x-on:click="closePassword()">Cancel</button>
                        <button type="submit" class="btn btn-primary" :data-loading="saving || null" :aria-busy="saving.toString()">
                            <span>Update password</span>
                            <x-ui.icon name="spinner" :size="16" class="btn-spinner" x-show="saving" x-cloak />
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</x-layouts.workspace>
