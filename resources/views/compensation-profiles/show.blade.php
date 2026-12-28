@extends('layouts.app')

@section('title', 'Compensation Profile')
@section('heading', 'Compensation Profile')

@section('content')
    <div class="ui-card">
        <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-3">
            <div>
                <dt class="ui-muted-label">Employee</dt>
                <dd class="mt-1">
                    <a href="{{ route('employees.show', $profile->employmentRecord->employee) }}" class="text-brand hover:underline">
                        {{ $profile->employmentRecord->employee->full_name }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="ui-muted-label">Position</dt>
                <dd class="mt-1">{{ $profile->employmentRecord->position->position_title }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Pay Basis</dt>
                <dd class="mt-1">{{ \App\Services\DisplayLabel::for($profile->pay_basis) }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Grade &amp; Step</dt>
                <dd class="mt-1">
                    {{ $profile->gradeStep ? 'SG '.$profile->gradeStep->grade_number.' Step '.$profile->gradeStep->step_number : '—' }}
                </dd>
            </div>
            <div>
                <dt class="ui-muted-label">Basic Rate</dt>
                <dd class="mt-1">
                    <x-money :value="$profile->basic_rate" symbol />
                </dd>
            </div>
            <div>
                <dt class="ui-muted-label">Service Fraction</dt>
                <dd class="mt-1">{{ $profile->service_fraction }}</dd>
            </div>
            <div>
                <dt class="ui-muted-label">Effective</dt>
                <dd class="mt-1">
                    {{ $profile->effective_from?->format('M d, Y') }} – {{ $profile->effective_to?->format('M d, Y') ?? 'present' }}
                </dd>
            </div>
        </dl>

        @can('compensation.manage')
            <div class="mt-6 flex gap-3">
                <x-button icon="edit" variant="secondary" href="{{ route('compensation-profiles.edit', $profile) }}">Edit</x-button>
                <x-destructive-form :action="route('compensation-profiles.destroy', $profile)" title="Delete compensation profile?" confirm="Delete profile"
                    :context="$profile->employmentRecord->employee->full_name.' · '.$profile->employmentRecord->position->position_title.' · effective '.$profile->effective_from?->format('M d, Y')"
                    consequence="This permanently deletes the compensation profile." />
            </div>
        @endcan
    </div>
@endsection
