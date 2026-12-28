@extends('layouts.app')

@section('title', 'Employment Records')
@section('heading', 'Employment Records')

@section('content')
    <x-page-header description="Appointments linking employees to departments, positions, and employment types.">
        @can('employees.manage')
            <x-button icon="add" variant="primary" href="{{ route('employment-records.create') }}">
                Add Employment Record
            </x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('employment-records.index')" label="Search employee, position or department" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" :keep="['employee_id' => $employeeId]" />
        <x-results :items="$employmentRecords" :filtered="array_filter($filters) !== []" />
        <x-table label="Employment Records records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Employee</th>
                    <th scope="col" class="px-4 py-3 text-left">Position and department</th>
                    <th scope="col" class="px-4 py-3 text-left">Start</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employmentRecords as $record)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">
                            <a href="{{ route('employment-records.show', $record) }}" class="font-medium text-brand hover:underline">
                                {{ $record->employee->list_name }}
                            </a>
                            <div class="ui-table-secondary font-mono">{{ $record->employee->employee_number }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $record->position->position_title }}<span class="ui-table-secondary">{{ $record->department->department_name }} · {{ $record->employmentType->employment_type_name }}</span></td>
                        <td class="px-4 py-3 text-muted">{{ $record->start_date?->format('M d, Y') }}</td>
                        <td class="px-4 py-3 text-center"><x-status :value="$record->employment_status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No employment records match your search.' : 'No employment records.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $employmentRecords->links() }}</div>
@endsection
