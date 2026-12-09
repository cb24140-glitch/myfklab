<x-layouts.workspace :title="'Edit '.$user->full_name" current="users" :breadcrumbs="[['label' => 'User management', 'url' => route('m1.users.index')], ['label' => $user->full_name, 'url' => route('m1.users.show', $user)], ['label' => 'Edit', 'url' => null]]">
    <x-ui.page-header :title="'Edit '.$user->full_name" description="Change the account's details. Approval is decided from the account page." />

    <div class="max-w-3xl">
        @include('module1.users._form')
    </div>
</x-layouts.workspace>
