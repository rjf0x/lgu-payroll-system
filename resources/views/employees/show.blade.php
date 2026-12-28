@extends('layouts.app')
@section('title', 'Employee')
@section('heading', $employee->full_name)
@section('content')
    <x-page-header :description="'Employee workspace · '.$employee->employee_number">
        <x-button icon="back" :href="route('employees.index', $directoryContext)">Back to directory</x-button>
        @can('employees.manage')
            <x-button icon="edit" :href="route('employees.edit', $employee)" variant="primary">Edit employee</x-button>
        @endcan
    </x-page-header>
    <nav aria-label="Employee sections" class="mb-6 flex flex-wrap gap-3 text-sm">
        @foreach (['employment' => 'Employment', 'compensation' => 'Compensation', 'earnings' => 'Earnings', 'deductions' => 'Deductions'] as $anchor => $label)
            <x-button icon="list" :href="'#'.$anchor">{{ $label }}</x-button>
        @endforeach
    </nav>
    <div class="grid min-w-0 gap-6 xl:grid-cols-3">
        <div class="min-w-0">
            <x-card heading="Personal details">
                <dl class="space-y-4 text-sm">
                    @foreach (['Employee number' => $employee->employee_number, 'Sex' => \App\Services\DisplayLabel::for($employee->sex), 'Civil status' => \App\Services\DisplayLabel::for($employee->civil_status), 'Birth date' => $employee->birth_date?->format('M d, Y'), 'Email' => $employee->email, 'Contact number' => $employee->contact_number, 'Address' => $employee->address] as $label => $value)
                        <div><dt class="ui-muted-label">{{ $label }}</dt><dd class="mt-1 break-words font-medium">{{ $value ?: 'Not provided' }}</dd></div>
                    @endforeach
                </dl>
            </x-card>
        </div>
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-card id="employment" heading="Employment Records" class="scroll-mt-6">
                @can('employees.manage')
                    <x-button icon="add" :href="route('employment-records.create', ['employee_id' => $employee->employee_id, 'employee_workspace' => 1])" class="mb-3">Add employment</x-button>
                @endcan
                <ul class="divide-y divide-line">
                    @forelse ($employee->employmentRecords as $record)
                        <li class="py-4 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <a href="{{ route('employment-records.show', $record) }}" class="inline-flex min-h-11 items-center font-semibold text-brand hover:underline">{{ $record->position->position_title }}</a>
                                <x-status :value="$record->employment_status" />
                            </div>
                            <p class="text-muted">{{ $record->department->department_name }} · {{ $record->employmentType->employment_type_name }} · Started {{ $record->start_date?->format('M d, Y') }}</p>
                            @can('compensation.manage')
                                <div class="mt-3 flex flex-wrap gap-2" aria-label="Add related records for {{ $record->position->position_title }}">
                                    <x-button icon="add" :href="route('compensation-profiles.create', ['employment_id' => $record->employment_id, 'employee_workspace' => 1])">Add compensation</x-button>
                                    <x-button icon="add" :href="route('employee-earning-assignments.create', ['employment_id' => $record->employment_id, 'employee_workspace' => 1])">Add earning</x-button>
                                    <x-button icon="add" :href="route('employee-deduction-assignments.create', ['employment_id' => $record->employment_id, 'employee_workspace' => 1])">Add deduction</x-button>
                                </div>
                            @endcan
                        </li>
                    @empty
                        <li class="py-4 text-sm text-muted">No employment records. Add an employment record before assigning compensation, earnings, or deductions.</li>
                    @endforelse
                </ul>
            </x-card>
            <x-employee-assignment-section id="compensation" heading="Compensation" :records="$compensation" route="compensation-profiles" :employee="$employee" kind="compensation" />
            <x-employee-assignment-section id="earnings" heading="Earnings" :records="$earnings" route="employee-earning-assignments" :employee="$employee" kind="earnings" />
            <x-employee-assignment-section id="deductions" heading="Deductions" :records="$deductions" route="employee-deduction-assignments" :employee="$employee" kind="deductions" />
        </div>
    </div>
    @can('employees.manage')
        <details class="ui-card mt-6" @if ($errors->has('reason')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold">Archive this employee</summary>
            <p class="mt-2 text-sm text-muted">Removes the employee from the active directory. Their records are kept.</p>
            <x-destructive-form :action="route('employees.destroy', $employee)" class="mt-3 space-y-3" title="Archive employee?" confirm="Archive employee" button="Archive" icon="archive"
                :context="$employee->full_name.' · '.$employee->employee_number"
                consequence="The employee is removed from the active directory. Their existing records are kept.">
                <x-form.textarea name="reason" label="Archival reason" maxlength="2000" required />
            </x-destructive-form>
        </details>
    @endcan
@endsection
