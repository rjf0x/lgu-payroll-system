@extends('layouts.app')

@section('title', 'Position')
@section('heading', $position->position_title)

@section('content')
    <div class="rounded-xl border border-line bg-surface p-6 shadow-sm">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Code</dt>
                <dd class="mt-1 font-mono text-xs">{{ $position->position_code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Department</dt>
                <dd class="mt-1">
                    <a href="{{ route('departments.show', $position->department) }}" class="text-brand hover:underline">
                        {{ $position->department->department_name }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Salary Grade</dt>
                <dd class="mt-1">{{ $position->salary_grade ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Status</dt>
                <dd class="mt-1"><x-status :value="$position->status" /></dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Description</dt>
                <dd class="mt-1 text-ink">{{ $position->description ?: '—' }}</dd>
            </div>
        </dl>

        @can('employees.manage')
            <div class="mt-6 flex gap-3">
                <x-button icon="edit" variant="secondary" href="{{ route('positions.edit', $position) }}">Edit</x-button>
                <x-destructive-form :action="route('positions.destroy', $position)" title="Delete position?" confirm="Delete position"
                    :context="$position->position_title.' ('.$position->position_code.') · '.$position->department->department_name"
                    consequence="This permanently deletes the position. It is refused while appointments or employment history still refer to it." />
            </div>
        @endcan
    </div>
@endsection
