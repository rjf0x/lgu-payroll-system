@extends('layouts.app')

@section('title', 'Employee Deductions')
@section('heading', 'Employee Deduction Assignments')

@section('content')
    @if ($filterEmployee)
        <x-card class="mb-5">
            <p class="mb-3 text-sm text-muted">Showing records for <strong>{{ $filterEmployee->full_name }}</strong> · {{ $filterEmployee->employee_number }}</p>
            <div class="flex flex-wrap gap-3">
                <x-button icon="back" :href="route('employees.show', $filterEmployee)">Back to employee workspace</x-button>
                <x-button icon="list" :href="route('employee-deduction-assignments.index')">Show all employees</x-button>
            </div>
        </x-card>
    @endif
    <x-page-header description="Standing deductions assigned to an employment record (loans, dues, savings).">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('employee-deduction-assignments.create') }}">Add Assignment</x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('employee-deduction-assignments.index')" label="Search employee, deduction or reference" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" :keep="['employee_id' => $filterEmployee?->employee_id]" />
        <x-results :items="$assignments" :filtered="$filterEmployee !== null || array_filter($filters) !== []" />
        <x-table label="Employee Deductions records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Employee</th>
                    <th scope="col" class="px-4 py-3 text-left">Deduction</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Amount</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">%</th>
                    <th scope="col" class="px-4 py-3 text-left">Reference</th>
                    <th scope="col" class="px-4 py-3 text-left">Effective</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($assignments as $assignment)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">{{ $assignment->employmentRecord->employee->list_name }}</td>
                        <td class="px-4 py-3 text-muted">{{ $assignment->deductionType->deduction_name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$assignment->amount" symbol /></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $assignment->percentage !== null ? number_format((float) $assignment->percentage, 2).'%' : '—' }}</td>
                        <td class="px-4 py-3 text-muted">{{ $assignment->reference_number ?: '—' }}</td>
                        <td class="px-4 py-3 text-muted">{{ $assignment->effective_from?->format('M d, Y') }} – {{ $assignment->effective_to?->format('M d, Y') ?? 'present' }}</td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('employee-deduction-assignments.edit', $assignment)" :aria-label="'Edit deduction assignment #'.$assignment->getKey()" :title="'Edit deduction assignment #'.$assignment->getKey()">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No deduction assignments match your search.' : 'No deduction assignments.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $assignments->links() }}</div>
@endsection
