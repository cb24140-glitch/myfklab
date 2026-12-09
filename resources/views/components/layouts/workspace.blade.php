@props(['title', 'current' => null, 'breadcrumbs' => null])

{{-- Navigation, notifications and the account menu all follow the signed-in role, so pages pass only a title and their navigation key. --}}

@php
    $user = auth()->user();
    $home = \App\Support\HomeRoute::for($user);
@endphp

<x-layouts.app
    :title="$title"
    :nav="\App\Support\Navigation::for($user->role)"
    :current="$current"
    :breadcrumbs="$breadcrumbs ?? [['label' => $title, 'url' => null]]"
    :home-url="$home"
>
    <x-slot:actions>
        <x-shell.attention :items="app(\App\Support\Workspace\Attention::class)->for($user)" />
        <x-shell.account-menu :user="$user" :profile-url="\App\Support\Navigation::url($user->role, 'profile')" />
    </x-slot:actions>

    {{-- Confirmations are toasts (layouts/app). A problem that stopped the user's action stays here until they act on it. --}}
    @foreach (['form', 'account', 'equipment'] as $key)
        @error($key)
            <x-ui.notice tone="bad" icon="alert" class="mb-4 lg:mb-6" role="alert" tabindex="-1" data-page-alert>{{ $message }}</x-ui.notice>
        @enderror
    @endforeach

    {{ $slot }}
</x-layouts.app>
