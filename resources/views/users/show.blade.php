@extends('layouts.app')

@section('title', 'User Account')
@section('heading', $user->username)

@section('content')
    <div class="rounded-xl border border-line bg-surface p-6 shadow-sm">
        <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Username</dt>
                <dd class="mt-1 font-medium text-ink">{{ $user->username }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Email</dt>
                <dd class="mt-1">{{ $user->email ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Status</dt>
                <dd class="mt-1"><x-status :value="$user->account_status" /></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Linked Employee</dt>
                <dd class="mt-1">{{ $user->employee?->full_name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Last Login</dt>
                <dd class="mt-1"><x-local-time :value="$user->last_login_at" fallback="Never" /></dd>
            </div>
        </dl>

        <div class="mt-6">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-muted">Role Assignments</h3>
            <ul class="mt-2 divide-y divide-line rounded-lg border border-line text-sm">
                @forelse ($user->userRoles as $userRole)
                    <li class="flex items-center justify-between px-4 py-2">
                        <span>{{ $userRole->role->role_name }}</span>
                        <span class="text-xs text-muted">
                            <x-local-time :value="$userRole->assigned_at" format="M d, Y" />
                            @if ($userRole->assignedBy) · by {{ $userRole->assignedBy->username }} @endif
                        </span>
                    </li>
                @empty
                    <li class="px-4 py-3 text-muted">No roles assigned.</li>
                @endforelse
            </ul>
        </div>

        <div class="mt-6 flex gap-3">
            <x-button icon="edit" variant="secondary" href="{{ route('users.edit', $user) }}">Edit</x-button>
            @if ($user->user_id !== auth()->id())
                <x-destructive-form :action="route('users.destroy', $user)" title="Delete user account?" confirm="Delete account"
                    :context="$user->username.($user->email ? ' · '.$user->email : '')"
                    consequence="This permanently deletes the account and its sign-in access. An account that records refer to cannot be deleted; deactivate it instead." />
            @endif
        </div>
    </div>
@endsection
