@extends('layouts.app')

@section('title', 'Deduction Types')
@section('heading', 'Deduction Types')

@section('content')
    <x-page-header description="Loan, contribution, GABE, and other deduction definitions.">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('deduction-types.create') }}">Add Deduction Type</x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('deduction-types.index')" label="Search name or category" :filters="$filters" :statuses="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']" />
        <x-results :items="$deductionTypes" :filtered="array_filter($filters) !== []" />
        <x-table label="Deduction Types records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Name</th>
                    <th scope="col" class="px-4 py-3 text-left">Category</th>
                    <th scope="col" class="px-4 py-3 text-left">Computation</th>
                    <th scope="col" class="px-4 py-3 text-left">Statutory</th>
                    <th scope="col" class="px-4 py-3 text-left">Pre-tax</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($deductionTypes as $deductionType)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">{{ $deductionType->deduction_name }}</td>
                        <td class="px-4 py-3 text-muted">{{ \App\Services\DisplayLabel::for($deductionType->deduction_category) }}</td>
                        <td class="px-4 py-3 text-muted">{{ \App\Services\DisplayLabel::for($deductionType->computation_type) }}</td>
                        <td class="px-4 py-3">{{ $deductionType->is_statutory ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3">{{ $deductionType->is_pre_tax ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-center"><x-status :value="$deductionType->status" /></td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('deduction-types.edit', $deductionType)" :aria-label="'Edit '.$deductionType->deduction_name" :title="'Edit '.$deductionType->deduction_name">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No deduction types match your search.' : 'No deduction types.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $deductionTypes->links() }}</div>
@endsection
