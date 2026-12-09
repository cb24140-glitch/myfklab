@php
    $creating = ! $user->exists;
    $field = fn (string $name) => old($name, $user->{$name});
@endphp

<form method="POST" action="{{ $creating ? route('m1.users.store') : route('m1.users.update', $user) }}" class="grid gap-4 lg:gap-6" novalidate>
    @csrf
    @unless ($creating)
        @method('PUT')
    @endunless

    <x-ui.card title="Identity" description="Used to sign in. University IDs and emails must be unique.">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Full name" for="full_name" :error="$errors->first('full_name')" class="sm:col-span-2">
                <x-ui.input name="full_name" :value="$field('full_name')" maxlength="150" autocomplete="off" required :invalid="$errors->has('full_name')" :described-by="$errors->has('full_name') ? 'full_name-error' : null" />
            </x-ui.field>
            <x-ui.field label="University ID" for="university_id" :error="$errors->first('university_id')">
                <x-ui.input name="university_id" :value="$field('university_id')" maxlength="20" autocapitalize="characters" spellcheck="false" required :invalid="$errors->has('university_id')" :described-by="$errors->has('university_id') ? 'university_id-error' : null" />
            </x-ui.field>
            <x-ui.field label="Email" for="email" :error="$errors->first('email')">
                <x-ui.input name="email" type="email" :value="$field('email')" maxlength="150" spellcheck="false" required :invalid="$errors->has('email')" :described-by="$errors->has('email') ? 'email-error' : null" />
            </x-ui.field>
            <x-ui.field label="Role" for="role" :error="$errors->first('role')" hint="Lab Administrator is the System Administrator role.">
                <select name="role" id="role" class="input" @if ($errors->has('role')) aria-invalid="true" aria-describedby="role-error" @else aria-describedby="role-hint" @endif>
                    @foreach (\App\Models\User::ROLES as $role)
                        <option value="{{ $role }}" @selected($field('role') === $role)>{{ $role }}</option>
                    @endforeach
                </select>
            </x-ui.field>
        </div>
    </x-ui.card>

    <x-ui.card title="Contact and studies">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Phone number" for="phone_number" :optional="true" :error="$errors->first('phone_number')">
                <x-ui.input name="phone_number" type="tel" :value="$field('phone_number')" maxlength="20" :invalid="$errors->has('phone_number')" :described-by="$errors->has('phone_number') ? 'phone_number-error' : null" />
            </x-ui.field>
            <x-ui.field label="Study level" for="study_level" :optional="true" :error="$errors->first('study_level')">
                <x-ui.input name="study_level" :value="$field('study_level')" maxlength="30" placeholder="For example, Year 2" :invalid="$errors->has('study_level')" />
            </x-ui.field>
            <x-ui.field label="Academic programme" for="academic_program" :optional="true" :error="$errors->first('academic_program')" class="sm:col-span-2">
                <x-ui.input name="academic_program" :value="$field('academic_program')" maxlength="100" :invalid="$errors->has('academic_program')" />
            </x-ui.field>
        </div>
    </x-ui.card>

    <x-ui.card title="Emergency contact">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Name" for="emergency_contact_name" :optional="true" :error="$errors->first('emergency_contact_name')">
                <x-ui.input name="emergency_contact_name" :value="$field('emergency_contact_name')" maxlength="150" :invalid="$errors->has('emergency_contact_name')" />
            </x-ui.field>
            <x-ui.field label="Phone number" for="emergency_contact_phone" :optional="true" :error="$errors->first('emergency_contact_phone')">
                <x-ui.input name="emergency_contact_phone" type="tel" :value="$field('emergency_contact_phone')" maxlength="20" :invalid="$errors->has('emergency_contact_phone')" />
            </x-ui.field>
        </div>
    </x-ui.card>

    <x-ui.card title="Password" :description="$creating ? 'The person can change it from their profile after signing in.' : 'Leave both fields empty to keep the current password.'">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Password" for="password" :optional="! $creating" :error="$errors->first('password')" hint="At least 8 characters.">
                <x-ui.input name="password" type="password" autocomplete="new-password" maxlength="72" :required="$creating" :invalid="$errors->has('password')" :described-by="$errors->has('password') ? 'password-error' : 'password-hint'" />
            </x-ui.field>
            <x-ui.field label="Confirm password" for="password_confirmation" :optional="! $creating">
                <x-ui.input name="password_confirmation" type="password" autocomplete="new-password" maxlength="72" />
            </x-ui.field>
        </div>
    </x-ui.card>

    <div class="flex flex-wrap gap-2">
        <x-ui.button type="submit" icon="check">{{ $creating ? 'Create account' : 'Save changes' }}</x-ui.button>
        <x-ui.button variant="ghost" :href="$creating ? route('m1.users.index') : route('m1.users.show', $user)">Cancel</x-ui.button>
    </div>
</form>
