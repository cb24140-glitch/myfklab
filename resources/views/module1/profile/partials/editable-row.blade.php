{{--
    One profile row that reads as information and becomes a field while editing.
    Expects: $user, $bag (the "details" error bag), $name, $label, and optional $input attributes,
    $hint, $first (focus target when editing starts) and $empty (text when no value is saved).
    Errors come from the server on a full page load and from the in-page save (profile.errors).
--}}
@php
    $saved = $user->{$name};
    $error = $bag->first($name);
    $input ??= [];
    $hint ??= null;
    $type = $input['type'] ?? 'text';
    $describedBy = $error ? $name.'-error' : ($hint ? $name.'-hint' : null);
    $hintRef = $hint ? "'{$name}-hint'" : 'null';
@endphp

<div class="profile-row" :class="editing && 'is-editing'">
    <dt class="profile-row-label"><label for="{{ $name }}">{{ $label }}</label></dt>
    <dd class="profile-row-value">
        <div x-show="! editing">
            @if (filled($saved))
                <span @class(['num' => $type === 'tel'])>{{ $saved }}</span>
            @else
                <span class="profile-empty">{{ $empty ?? 'Not added' }}</span>
                <button type="button" class="profile-add" x-on:click="startEditing('{{ $name }}')">Add<span class="sr-only"> {{ mb_strtolower($label) }}</span></button>
            @endif
        </div>

        <div class="profile-field" x-show="editing" x-cloak>
            <x-ui.input
                :name="$name"
                :type="$type"
                :value="old($name, $saved)"
                :invalid="(bool) $error"
                :described-by="$describedBy"
                data-original="{{ $saved }}"
                :data-first-field="($first ?? false) ?: null"
                :maxlength="$input['maxlength'] ?? null"
                :autocomplete="$input['autocomplete'] ?? null"
                :placeholder="$input['placeholder'] ?? null"
                :inputmode="$input['inputmode'] ?? null"
                x-bind:aria-invalid="errorFor('{{ $name }}') ? 'true' : null"
                x-bind:aria-describedby="errorFor('{{ $name }}') ? '{{ $name }}-error' : {{ $hintRef }}"
                x-on:input="dirty = true"
            />
            <p id="{{ $name }}-error" class="field-error" x-show="errorFor('{{ $name }}')" @unless ($error) x-cloak @endunless>
                <x-ui.icon name="alert" :size="14" class="mt-px" />
                <span x-text="errorFor('{{ $name }}')">{{ $error }}</span>
            </p>
            @if ($hint)
                <p id="{{ $name }}-hint" class="field-hint" x-show="! errorFor('{{ $name }}')">{{ $hint }}</p>
            @endif
        </div>
    </dd>
</div>
