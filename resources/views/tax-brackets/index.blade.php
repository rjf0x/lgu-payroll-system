@extends('layouts.app')

@section('title', 'Tax Brackets')
@section('heading', 'Tax Brackets')

@section('content')
    <x-page-header description="Effective-dated withholding tax brackets.">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('tax-brackets.create') }}">Add Bracket</x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('tax-brackets.index')" label="Search tax type or frequency" :filters="$filters" />
        <x-results :items="$brackets" :filtered="array_filter($filters) !== []" />
        <x-table label="Tax Brackets records" :compact="true">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Tax Type</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Min Income</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Max Income</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Base Tax</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Marginal Rate</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($brackets as $bracket)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">{{ \App\Services\DisplayLabel::for($bracket->tax_type) }}<span class="ui-table-secondary">{{ \App\Services\DisplayLabel::for($bracket->pay_frequency) }} · from {{ $bracket->effective_from?->format('M d, Y') }}</span></td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$bracket->minimum_income" symbol /></td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$bracket->maximum_income" symbol /></td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$bracket->base_tax" symbol /></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $bracket->marginal_tax_rate * 100, 2), '0'), '.') }}%</td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('tax-brackets.edit', $bracket)" :aria-label="'Edit tax bracket #'.$bracket->getKey()" :title="'Edit tax bracket #'.$bracket->getKey()">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No tax brackets match your search.' : 'No tax brackets.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $brackets->links() }}</div>
@endsection
