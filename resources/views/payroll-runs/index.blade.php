@extends('layouts.app')

@section('title', $awaitingApproval ? 'Pending Approvals' : 'Monthly Payroll')
@section('heading', $awaitingApproval ? 'Pending Approvals' : 'Monthly Payroll Runs')

@section('content')
    @php($filtered = $status !== null || $periodId !== null)
    <x-page-header :description="$awaitingApproval ? 'Payroll runs submitted and waiting for a decision.' : 'Open a period to review its payroll run.'">
        @can('payroll.prepare')
            <x-button icon="add" variant="primary" href="{{ route('payroll-runs.create') }}">New Payroll Run</x-button>
        @endcan
    </x-page-header>

    <form method="GET" action="{{ route('payroll-runs.index') }}" class="mb-4 flex min-w-0 flex-wrap items-end gap-3">
        <x-form.select name="payroll_period_id" id="filter-period" label="Payroll period" :options="$periods->pluck('period_name', 'payroll_period_id')->all()" :selected="$periodId" placeholder="All periods" />
        <x-form.select name="status" id="filter-status" label="Status" :options="collect(['DRAFT', 'PENDING_APPROVAL', 'RETURNED', 'REJECTED', 'APPROVED', 'FINALIZED'])->mapWithKeys(fn ($option) => [$option => \App\Services\DisplayLabel::status($option)])->all()" :selected="$status" placeholder="All statuses" />
        <x-button icon="filter" type="submit">Apply filters</x-button>
        <x-button icon="reset" :href="route('payroll-runs.index')">Reset</x-button>
    </form>

    <div class="min-w-0">
        <x-results :items="$runs" :filtered="$filtered" />
        <x-table label="Monthly Payroll records">
            <thead>
                <tr>
                    <th scope="col" class="ui-table-primary">Period</th>
                    <th scope="col">Run</th>
                    <th scope="col">Type</th>
                    @if ($awaitingApproval)
                        <th scope="col" class="text-right">Employees</th>
                        <th scope="col" class="text-right">Net pay (PHP)</th>
                        <th scope="col">Submitted</th>
                    @else
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-right">Employees</th>
                        <th scope="col">Created By</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($runs as $run)
                    <tr>
                        <td class="ui-table-primary">
                            <a href="{{ route('payroll-runs.show', $run) }}" aria-label="{{ $run->payrollPeriod->period_name }}, open run #{{ $run->run_number }}">{{ $run->payrollPeriod->period_name }}</a>
                        </td>
                        <td>#{{ $run->run_number }}</td>
                        <td class="text-muted">{{ \App\Services\DisplayLabel::for($run->run_type) }}</td>
                        @if ($awaitingApproval)
                            <td class="text-right tabular-nums">{{ $run->details_count }}</td>
                            <td class="text-right font-semibold"><x-money :value="$run->details_sum_net_pay" /></td>
                            <td><x-local-time :value="$run->submitted_at" fallback="—" /><span class="ui-table-secondary">by {{ $run->submittedBy?->username ?? 'unavailable account' }}</span></td>
                        @else
                            <td class="text-center"><x-status :value="$run->status" /></td>
                            <td class="text-right tabular-nums">{{ $run->details_count }}</td>
                            <td class="text-muted">{{ $run->createdBy?->username }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-muted">{{ match (true) { $awaitingApproval => 'No payroll is waiting for approval.', $filtered => 'No payroll runs match these filters.', default => 'No payroll runs yet.' } }}</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $runs->links() }}</div>
@endsection
