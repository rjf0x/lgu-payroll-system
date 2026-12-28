@extends('layouts.app')

@section('title', 'Salary Schedule')
@section('heading', $schedule->schedule_name)

@section('content')
    <div class="mb-5 rounded-xl border border-line bg-surface p-6 shadow-sm">
        <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Effective From</dt>
                <dd class="mt-1">{{ $schedule->effective_from?->format('M d, Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Effective To</dt>
                <dd class="mt-1">{{ $schedule->effective_to?->format('M d, Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Reference</dt>
                <dd class="mt-1">{{ $schedule->reference_document ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Status</dt>
                <dd class="mt-1"><x-status :value="$schedule->status" /></dd>
            </div>
        </dl>

        @can('compensation.manage')
            <div class="mt-6 flex gap-3">
                <x-button icon="edit" variant="secondary" href="{{ route('salary-schedules.edit', $schedule) }}">Edit</x-button>
                <x-destructive-form :action="route('salary-schedules.destroy', $schedule)" title="Delete salary schedule?" confirm="Delete schedule and steps"
                    :context="$schedule->schedule_name.' · '.$schedule->gradeSteps->count().' grade step(s)'"
                    consequence="This permanently deletes the schedule and all of its grade steps. It is refused while a compensation profile uses any of them." />
            </div>
        @endcan
    </div>

    <div class="min-w-0">
        <div class="flex items-center justify-between border-b border-line px-6 py-4">
            <span class="text-sm font-semibold text-ink">Grade Steps</span>
            @can('compensation.manage')
                <x-button icon="add" :href="route('salary-grade-steps.create', ['salary_schedule_id' => $schedule->salary_schedule_id])" class="ui-button-compact">Add Grade Step</x-button>
            @endcan
        </div>
        <x-table label="Salary Schedule records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums ui-table-primary">Grade</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Step</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Monthly Salary</th>
                    <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schedule->gradeSteps as $step)
                    <tr>
                        <td class="px-4 py-3 text-right tabular-nums ui-table-primary">SG {{ $step->grade_number }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">Step {{ $step->step_number }}</td>
                        <td class="px-4 py-3 font-mono text-right tabular-nums">₱{{ number_format((float) $step->monthly_salary, 2) }}</td>
                        <td class="px-4 py-3 text-right ui-table-actions">
                            <x-action-menu :label="'Actions for salary grade '.$step->grade_number.' step '.$step->step_number">
                                @can('compensation.manage')
                                    <x-button icon="edit" variant="secondary" href="{{ route('salary-grade-steps.edit', $step) }}">Edit</x-button>
                                @endcan
                            </x-action-menu>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-muted">No grade steps yet.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>
@endsection
