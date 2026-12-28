@extends('layouts.app')

@section('title', 'Department')
@section('heading', $department->department_name)

@section('content')
    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="rounded-xl border border-line bg-surface p-6 shadow-sm lg:col-span-1">
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Code</dt>
                    <dd class="mt-1 font-mono text-xs">{{ $department->department_code }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Status</dt>
                    <dd class="mt-1"><x-status :value="$department->status" /></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Description</dt>
                    <dd class="mt-1 text-ink">{{ $department->description ?: '—' }}</dd>
                </div>
            </dl>

            @can('employees.manage')
                <div class="mt-6 flex gap-3">
                    <x-button icon="edit" variant="secondary" href="{{ route('departments.edit', $department) }}">Edit</x-button>
                    <x-destructive-form :action="route('departments.destroy', $department)" title="Delete department?" confirm="Delete department"
                        :context="$department->department_name.' ('.$department->department_code.')'"
                        consequence="This permanently deletes the department. It is refused while positions, appointments or employment history still refer to it." />
                </div>
            @endcan
        </div>

        <div class="rounded-xl border border-line bg-surface shadow-sm lg:col-span-2">
            <div class="border-b border-line px-6 py-4 text-sm font-semibold text-ink">Positions</div>
            <ul class="divide-y divide-line text-sm">
                @forelse ($department->positions as $position)
                    <li class="flex items-center justify-between px-6 py-3">
                        <a href="{{ route('positions.show', $position) }}" class="text-brand hover:underline">{{ $position->position_title }}</a>
                        <span class="text-xs text-muted">SG {{ $position->salary_grade ?? '—' }}</span>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-muted">No positions in this department.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
