@extends('layouts.app')

@section('title', 'Earning Types')
@section('heading', 'Earning Types')

@section('content')
    <x-page-header description="Allowance and earning definitions used by payroll.">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('earning-types.create') }}">Add Earning Type</x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('earning-types.index')" label="Search name or category" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" />
        <x-results :items="$earningTypes" :filtered="array_filter($filters) !== []" />
        <x-table label="Earning Types records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Name</th>
                    <th scope="col" class="px-4 py-3 text-left">Category</th>
                    <th scope="col" class="px-4 py-3 text-left">Computation</th>
                    <th scope="col" class="px-4 py-3 text-left">Taxable</th>
                    <th scope="col" class="px-4 py-3 text-left">Recurring</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($earningTypes as $earningType)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">{{ $earningType->earning_name }}</td>
                        <td class="px-4 py-3 text-muted">{{ \App\Services\DisplayLabel::for($earningType->earning_category) }}</td>
                        <td class="px-4 py-3 text-muted">{{ \App\Services\DisplayLabel::for($earningType->computation_type) }}</td>
                        <td class="px-4 py-3">{{ $earningType->is_taxable ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3">{{ $earningType->is_recurring ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-center"><x-status :value="$earningType->status" /></td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('earning-types.edit', $earningType)" :aria-label="'Edit '.$earningType->earning_name" :title="'Edit '.$earningType->earning_name">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No earning types match your search.' : 'No earning types.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $earningTypes->links() }}</div>
@endsection
