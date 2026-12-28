@extends('layouts.app')

@section('title', 'Departments')
@section('heading', 'Departments')

@section('content')
    <x-page-header description="Organizational units used by positions and employment records.">
        @can('employees.manage')
            <x-button icon="add" variant="primary" href="{{ route('departments.create') }}">
                Add Department
            </x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('departments.index')" label="Search name or code" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" />
        <x-results :items="$departments" :filtered="array_filter($filters) !== []" />
        <x-table label="Departments records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left">Code</th>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Name</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Positions</th>
                    @can('employees.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($departments as $department)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $department->department_code }}</td>
                        <td class="px-4 py-3 ui-table-primary"><a href="{{ route('departments.show', $department) }}">{{ $department->department_name }}</a></td>
                        <td class="px-4 py-3 text-center"><x-status :value="$department->status" /></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $department->positions_count }}</td>
                        @can('employees.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('departments.edit', $department)" :aria-label="'Edit '.$department->department_name" :title="'Edit '.$department->department_name">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No departments match your search.' : 'No departments yet.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $departments->links() }}</div>
@endsection
