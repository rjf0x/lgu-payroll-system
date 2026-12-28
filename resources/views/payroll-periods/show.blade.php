@extends('layouts.app')

@section('title', 'Payroll Period Details')
@section('heading', 'Payroll Period Details')

@section('content')
    <x-page-header description="Review this schedule and the individual status of each associated payroll run.">
        <x-button icon="back" variant="secondary" href="{{ route('payroll-periods.index') }}" class="ui-button-compact">Back to Payroll Periods</x-button>
    </x-page-header>
    <section class="mb-6 ui-card" aria-labelledby="period-heading">
        <h2 id="period-heading" class="mb-4 text-xl font-semibold">{{ $period->period_name }}</h2>
        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="ui-muted-label">Payroll type</dt><dd class="mt-1 font-medium">{{ \App\Services\DisplayLabel::for($period->payroll_type) }}</dd></div>
            <div><dt class="ui-muted-label">Coverage period</dt><dd class="mt-1 font-medium">{{ $period->start_date->format('M d, Y') }} &ndash; {{ $period->end_date->format('M d, Y') }}</dd></div>
            <div><dt class="ui-muted-label">Scheduled pay date</dt><dd class="mt-1 font-medium">{{ $period->pay_date->format('M d, Y') }}</dd></div>
            <div><dt class="ui-muted-label">Period status</dt><dd class="mt-1"><x-status :value="$period->status" /></dd></div>
        </dl>
        <p class="my-4 text-sm text-muted">Closing a period blocks new runs and preserves existing transactions. Period details are locked once runs exist.</p>
        @include('payroll-periods._actions')
    </section>
    <h2 class="mb-3 text-lg font-semibold">Associated payroll runs ({{ $period->runs_count }})</h2>
    <x-results :items="$runs" />
    <x-table label="Associated payroll runs">
        <thead><tr><th scope="col" class="ui-table-primary">Run</th><th scope="col">Type</th><th scope="col" class="text-center">Run status</th></tr></thead>
        <tbody>
            @forelse ($runs as $run)
                <tr><td class="ui-table-primary"><a href="{{ route('payroll-runs.show', $run) }}" aria-label="#{{ $run->run_number }}, open this payroll run">#{{ $run->run_number }}</a></td><td>{{ \App\Services\DisplayLabel::for($run->run_type) }}</td><td class="text-center"><x-status :value="$run->status" /></td></tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted">No payroll runs have been created for this period.</td></tr>
            @endforelse
        </tbody>
    </x-table>
    <div class="mt-4">{{ $runs->links() }}</div>
@endsection
