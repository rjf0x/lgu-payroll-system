@extends('layouts.app')

@section('title', 'User Accounts')
@section('heading', 'User Accounts')

@section('content')
    <x-page-header description="Accounts, role assignments, and account status.">
        <x-button icon="add" variant="primary" href="{{ route('users.create') }}">
            Add User
        </x-button>
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('users.index')" label="Search username, email or employee" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" />
        <x-results :items="$users" :filtered="array_filter($filters) !== []" />
        <x-table label="User Accounts records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Username</th>
                    <th scope="col" class="px-4 py-3 text-left">Role(s)</th>
                    <th scope="col" class="px-4 py-3 text-left">Employee</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    @can('users.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium text-ink ui-table-primary"><a href="{{ route('users.show', $user) }}">{{ $user->username }}</a></td>
                        <td class="px-4 py-3 text-muted">{{ $user->roles->pluck('role_name')->implode(', ') ?: '—' }}</td>
                        <td class="px-4 py-3 text-muted">{{ $user->employee?->full_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-center"><x-status :value="$user->account_status" /></td>
                        @can('users.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('users.edit', $user)" :aria-label="'Edit account '.$user->username" :title="'Edit account '.$user->username">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No accounts match your search.' : 'No user accounts.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
