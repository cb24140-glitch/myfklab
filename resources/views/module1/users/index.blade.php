@use('App\Services\Module1\LocalTime')
@php
    $filtered = filled($filters['q']) || $filters['role'] || $filters['status'];
@endphp

<x-layouts.workspace title="User management" current="users">
    <x-ui.page-header title="User management" description="Approve new accounts and keep every user record current.">
        <x-slot:actions>
            <x-ui.button icon="plus" :href="route('m1.users.create')">Add user</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="card" aria-label="User accounts">
        <form method="GET" action="{{ route('m1.users.index') }}" class="grid gap-3 px-5 pb-4 pt-5 sm:grid-cols-2 md:px-6 lg:flex lg:flex-wrap lg:items-end" role="search">
            <x-ui.field label="Search" for="user-search" class="lg:w-72">
                <x-ui.input name="q" id="user-search" type="search" icon="search" :value="$filters['q']" placeholder="Name, University ID or email" autocomplete="off" spellcheck="false" />
            </x-ui.field>
            <x-ui.field label="Role" for="user-role" class="lg:w-56">
                <select name="role" id="user-role" class="input">
                    <option value="">All roles</option>
                    @foreach (\App\Models\User::ROLES as $role)
                        <option value="{{ $role }}" @selected($filters['role'] === $role)>{{ $role }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field label="Account status" for="user-status" class="lg:w-48">
                <select name="status" id="user-status" class="input">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\User::ACCOUNT_STATUSES as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }} ({{ $statusCounts[$status] ?? 0 }})</option>
                    @endforeach
                </select>
            </x-ui.field>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <x-ui.button type="submit" variant="secondary" icon="search">Apply</x-ui.button>
                @if ($filtered)
                    <x-ui.button variant="ghost" :href="route('m1.users.index')">Clear</x-ui.button>
                @endif
            </div>
        </form>

        @if ($users->isEmpty())
            <x-ui.empty-state icon="users" :title="$filtered ? 'No accounts match' : 'No accounts yet'" :heading-level="2">
                {{ $filtered ? 'Try another name or ID, or clear the filters.' : 'Accounts appear here when students register or you add one.' }}
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col" class="hidden sm:table-cell">University ID</th>
                            <th scope="col" class="hidden md:table-cell">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="hidden xl:table-cell">Registered</th>
                        </tr>
                    </thead>
                    <tbody x-data="clickableRows" @click="openRow($event)">
                        @foreach ($users as $account)
                            <tr class="group cursor-pointer">
                                <td data-stack="main">
                                    <a href="{{ route('m1.users.show', $account) }}" class="font-medium group-hover:underline" data-row-link>{{ $account->full_name }}</a>
                                    <span class="block text-xs text-ink-faint" translate="no">{{ $account->email }}</span>
                                </td>
                                <td class="hidden sm:table-cell"><x-ui.asset-tag label="University ID">{{ $account->university_id }}</x-ui.asset-tag></td>
                                <td class="cell-muted hidden md:table-cell">{{ $account->role }}</td>
                                <td data-stack="status"><x-ui.badge :status="$account->account_status" /></td>
                                <td class="cell-muted hidden whitespace-nowrap xl:table-cell">
                                    <time datetime="{{ $account->created_at->toIso8601String() }}">{{ LocalTime::format($account->created_at, 'D MMM YYYY') }}</time>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-ui.pagination :paginator="$users" noun="account" />
    </section>
</x-layouts.workspace>
