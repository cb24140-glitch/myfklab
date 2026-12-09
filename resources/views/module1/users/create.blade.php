<x-layouts.workspace title="Add user" current="users" :breadcrumbs="[['label' => 'User management', 'url' => route('m1.users.index')], ['label' => 'Add user', 'url' => null]]">
    <x-ui.page-header title="Add user" description="Accounts you add are approved straight away, with you recorded as the approver." />

    <div class="max-w-3xl">
        @include('module1.users._form')
    </div>
</x-layouts.workspace>
