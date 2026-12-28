@extends('layouts.app')

@section('title', 'Compensation Profiles')
@section('heading', 'Compensation Profiles')

@section('content')
    @if ($filterEmployee)
        <x-card class="mb-5">
            <p class="mb-3 text-sm text-muted">Showing records for <strong>{{ $filterEmployee->full_name }}</strong> · {{ $filterEmployee->employee_number }}</p>
            <div class="flex flex-wrap gap-3">
                <x-button icon="back" :href="route('employees.show', $filterEmployee)">Back to employee workspace</x-button>
                <x-button icon="list" :href="route('compensation-profiles.index')">Show all employees</x-button>
            </div>
        </x-card>
    @endif
    <x-page-header description="Grade-and-step or direct-rate compensation attached to an employment record.">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('compensation-profiles.create') }}">
                Add Compensation Profile
            </x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('compensation-profiles.index')" label="Search employee or position" :filters="$filters" :keep="['employee_id' => $filterEmployee?->employee_id]" />
        <x-results :items="$profiles" :filtered="$filterEmployee !== null || array_filter($filters) !== []" />
        <x-table label="Compensation Profiles records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Employee</th>
                    <th scope="col" class="px-4 py-3 text-left">Basis</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Rate</th>
                    <th scope="col" class="px-4 py-3 text-left">Effective</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($profiles as $profile)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">
                            <a href="{{ route('compensation-profiles.show', $profile) }}" class="font-medium text-brand hover:underline">
                                {{ $profile->employmentRecord->employee->list_name }}
                            </a>
                            <div class="ui-table-secondary">{{ $profile->employmentRecord->position->position_title }}</div>
                        </td>
                        <td class="px-4 py-3 text-muted">
                            {{ $profile->gradeStep ? 'Grade & Step' : \App\Services\DisplayLabel::for($profile->pay_basis) }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            <x-money :value="($profile->gradeStep->monthly_salary ?? $profile->basic_rate)" symbol />
                        </td>
                        <td class="px-4 py-3 text-muted">
                            {{ $profile->effective_from?->format('M d, Y') }} – {{ $profile->effective_to?->format('M d, Y') ?? 'present' }}
                        </td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('compensation-profiles.edit', $profile)" :aria-label="'Edit compensation profile of '.$profile->employmentRecord->employee->full_name" :title="'Edit compensation profile of '.$profile->employmentRecord->employee->full_name">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No compensation profiles match your search.' : 'No compensation profiles.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $profiles->links() }}</div>
@endsection
