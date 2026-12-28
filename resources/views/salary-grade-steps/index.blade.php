@extends('layouts.app')

@section('title', 'Salary Grade Steps')
@section('heading', 'Salary Grade Steps')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex min-w-0 flex-wrap items-end gap-3">
            <select name="salary_schedule_id" class="ui-field" aria-label="Salary schedule" id="filter-salary-schedule-id">
                <option value="">All schedules</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->salary_schedule_id }}" @selected($scheduleId === $schedule->salary_schedule_id)>
                        {{ $schedule->schedule_name }}
                    </option>
                @endforeach
            </select>
            <x-button icon="filter" type="submit">Apply filters</x-button>
            <x-button icon="reset" :href="route('salary-grade-steps.index')">Reset</x-button>
        </form>

        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('salary-grade-steps.create', ['salary_schedule_id' => $scheduleId]) }}">
                Add Grade Step
            </x-button>
        @endcan
    </div>

    <div class="min-w-0">
        <x-results :items="$gradeSteps" :filtered="$scheduleId !== null" />
        <x-table label="Salary Grade Steps records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Schedule</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Grade</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Step</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Monthly Salary</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($gradeSteps as $step)
                    <tr>
                        <td class="px-4 py-3 text-muted ui-table-primary">{{ $step->salarySchedule->schedule_name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">SG {{ $step->grade_number }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">Step {{ $step->step_number }}</td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$step->monthly_salary" symbol /></td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('salary-grade-steps.edit', $step)" :aria-label="'Edit salary grade '.$step->grade_number.' step '.$step->step_number" :title="'Edit salary grade '.$step->grade_number.' step '.$step->step_number">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No grade steps.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $gradeSteps->links() }}</div>
@endsection
