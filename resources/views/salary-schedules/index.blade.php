@extends('layouts.app')

@section('title', 'Salary Schedules')
@section('heading', 'Salary Schedules')

@section('content')
    <x-page-header description="The LGU-adopted salary schedules and their effective periods.">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('salary-schedules.create') }}">
                Add Schedule
            </x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-results :items="$schedules" />
        <x-table label="Salary Schedules records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Schedule</th>
                    <th scope="col" class="px-4 py-3 text-left">Effective From</th>
                    <th scope="col" class="px-4 py-3 text-left">Effective To</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Grade Steps</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">
                            <a href="{{ route('salary-schedules.show', $schedule) }}" class="font-medium text-brand hover:underline">
                                {{ $schedule->schedule_name }}
                            </a>
                            <div class="ui-table-secondary">{{ $schedule->reference_document }}</div>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $schedule->effective_from?->format('M d, Y') }}</td>
                        <td class="px-4 py-3 text-muted">{{ $schedule->effective_to?->format('M d, Y') ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $schedule->grade_steps_count }}</td>
                        <td class="px-4 py-3 text-center"><x-status :value="$schedule->status" /></td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('salary-schedules.edit', $schedule)" :aria-label="'Edit '.$schedule->schedule_name" :title="'Edit '.$schedule->schedule_name">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-muted">No salary schedules.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $schedules->links() }}</div>
@endsection
