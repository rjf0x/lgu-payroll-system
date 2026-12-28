@extends('layouts.app')

@section('title', 'Grade Step')
@section('heading', 'SG '.$gradeStep->grade_number.' Step '.$gradeStep->step_number)

@section('content')
    <div class="ui-card">
        <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-4">
            <div>
                <dt class="ui-muted-label">Schedule</dt>
                <dd class="mt-1">
                    <a href="{{ route('salary-schedules.show', $gradeStep->salarySchedule) }}" class="text-brand hover:underline">
                        {{ $gradeStep->salarySchedule->schedule_name }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="ui-muted-label">Grade</dt>
                <dd class="mt-1">{{ $gradeStep->grade_number }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Step</dt>
                <dd class="mt-1">{{ $gradeStep->step_number }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Monthly Salary</dt>
                <dd class="mt-1"><x-money :value="$gradeStep->monthly_salary" symbol /></dd>
            </div>
        </dl>

        @can('compensation.manage')
            <div class="mt-6 flex gap-3">
                <x-button icon="edit" variant="secondary" href="{{ route('salary-grade-steps.edit', $gradeStep) }}">Edit</x-button>
                <x-destructive-form :action="route('salary-grade-steps.destroy', $gradeStep)" title="Delete grade step?" confirm="Delete grade step"
                    :context="$gradeStep->salarySchedule->schedule_name.' · SG '.$gradeStep->grade_number.' Step '.$gradeStep->step_number.' · ₱'.number_format((float) $gradeStep->monthly_salary, 2)"
                    consequence="This permanently deletes the grade step. It is refused while a compensation profile uses it." />
            </div>
        @endcan
    </div>
@endsection
