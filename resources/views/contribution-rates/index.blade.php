@extends('layouts.app')

@section('title', 'Contribution Rates')
@section('heading', 'Contribution Rates')

@section('content')
    <x-page-header description="Effective-dated GSIS, PhilHealth, and Pag-IBIG rates.">
        @can('compensation.manage')
            <x-button icon="add" variant="primary" href="{{ route('contribution-rates.create') }}">Add Rate</x-button>
        @endcan
    </x-page-header>

    <div class="min-w-0">
        <x-list-filters :action="route('contribution-rates.index')" label="Search contribution type" :filters="$filters" />
        <x-results :items="$rates" :filtered="array_filter($filters) !== []" />
        <x-table label="Contribution Rates records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Contribution</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Min</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Max</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Employee</th>
                    <th scope="col" class="px-4 py-3 text-right tabular-nums">Employer</th>
                    <th scope="col" class="px-4 py-3 text-left">Effective</th>
                    @can('compensation.manage')
                        <th scope="col" class="px-4 py-3 text-right ui-table-actions">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($rates as $rate)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary">{{ \App\Services\DisplayLabel::for($rate->contribution_type) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$rate->minimum_compensation" symbol /></td>
                        <td class="px-4 py-3 text-right tabular-nums"><x-money :value="$rate->maximum_compensation" symbol /></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $rate->employee_rate * 100, 2), '0'), '.') }}%</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $rate->employer_rate * 100, 2), '0'), '.') }}%</td>
                        <td class="px-4 py-3 text-muted">{{ $rate->effective_from?->format('M d, Y') }} – {{ $rate->effective_to?->format('M d, Y') ?? 'present' }}</td>
                        @can('compensation.manage')
                            <td class="px-4 py-3 text-right ui-table-actions">
                                <x-button icon="edit" class="ui-button-compact" :href="route('contribution-rates.edit', $rate)" :aria-label="'Edit contribution rate #'.$rate->getKey()" :title="'Edit contribution rate #'.$rate->getKey()">Edit</x-button>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-muted">{{ array_filter($filters) !== [] ? 'No contribution rates match your search.' : 'No contribution rates.' }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $rates->links() }}</div>
@endsection
