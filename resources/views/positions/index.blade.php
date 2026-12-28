@extends('layouts.app')

@section('title', 'Positions')
@section('heading', 'Positions')

@section('content')
    <x-page-header description="Positions and the salary grade assigned to each.">
        @can('employees.manage')
            <x-button icon="add" variant="primary" href="{{ route('positions.create') }}">
                Add Position
            </x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('positions.index')" label="Search title, code or department" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" />
        <x-results :items="$positions" :filtered="array_filter($filters) !== []" />
        <x-table label="Positions records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left">Code</th>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Title</th>
                    <th scope="col" class="px-4 py-3 text-left">Department</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">SG</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    @can('employees.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($positions as $position)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $position->position_code }}</td>
                        <td class="px-4 py-3 ui-table-primary"><a href="{{ route('positions.show', $position) }}">{{ $position->position_title }}</a></td>
                        <td class="px-4 py-3 text-muted">{{ $position->department->department_name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $position->salary_grade ?? '—' }}</td>
                        <td class="px-4 py-3 text-center"><x-status :value="$position->status" /></td>
                        @can('employees.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('positions.edit', $position)" :aria-label="'Edit '.$position->position_title" :title="'Edit '.$position->position_title">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No positions match your search.' : 'No positions yet.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $positions->links() }}</div>
@endsection
