@extends('layouts.app')

@section('title', 'Position')
@section('heading', $position->position_title)

@section('content')
    <div class="ui-card">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <dt class="ui-muted-label">Code</dt>
                <dd class="mt-1 font-mono text-xs">{{ $position->position_code }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Department</dt>
                <dd class="mt-1">
                    <a href="{{ route('departments.show', $position->department) }}" class="text-brand hover:underline">
                        {{ $position->department->department_name }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="ui-muted-label">Salary Grade</dt>
                <dd class="mt-1">{{ $position->salary_grade ?? '—' }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Status</dt>
                <dd class="mt-1"><x-status :value="$position->status" /></dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="ui-muted-label">Description</dt>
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
