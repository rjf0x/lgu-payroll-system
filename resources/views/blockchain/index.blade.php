@extends('layouts.app')

@section('title', 'Payroll Verification')
@section('heading', 'Payroll Verification')

@section('content')
    <p class="mb-4 text-sm text-muted">
        Verify current payroll data against its registered blockchain version. Employee and payroll details stay in MySQL.
    </p>

    <section aria-labelledby="registry-heading" class="mb-8 min-w-0">
        <h2 id="registry-heading" class="ui-section-heading mb-4">Payroll registrations</h2>
        <x-results :items="$registrations" />
        <x-table label="Payroll integrity registrations">
            <thead><tr>
                <th scope="col" class="ui-table-primary">Period / Run</th>
                <th scope="col" class="text-right tabular-nums">Revision</th>
                <th scope="col" class="text-center">Submission</th>
                <th scope="col">Last integrity check</th>
            </tr></thead>
            <tbody>
                @forelse ($registrations as $registration)
                    <tr>
                        <td class="ui-table-primary"><a href="{{ route('payroll-registrations.show', $registration) }}">{{ $registration->period_snapshot['period_name'] }} #{{ $registration->payrollRun->run_number }}</a></td>
                        <td class="text-right tabular-nums">{{ $registration->revision }}</td>
                        <td class="text-center"><x-status :value="$registration->status" /></td>
                        <td>
                            @if ($registration->latestVerification)
                                <x-status :value="$registration->latestVerification->verification_result" />
                                <p class="ui-table-secondary"><x-local-time :value="$registration->latestVerification->verified_at" show-timezone /></p>
                            @else
                                Not checked
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-muted">No versioned payroll registrations yet.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        <div class="mt-4">{{ $registrations->links() }}</div>
    </section>

    <h2 class="ui-section-heading mb-1">Earlier proofs</h2>
    <p class="mb-4 text-sm text-muted">Proofs recorded before payroll registrations were introduced.</p>

    <div class="min-w-0">
        <x-results :items="$anchors" />
        <x-table label="Payroll Verification records">
            <thead class="bg-canvas text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left ui-table-primary">Period / Run</th>
                    <th scope="col" class="px-4 py-3 text-left">Network</th>
                    <th scope="col" class="px-4 py-3 text-center">Status</th>
                    <th scope="col" class="px-4 py-3 text-left">Anchored</th>
                    <th scope="col" class="px-4 py-3 text-left">Hash</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($anchors as $anchor)
                    <tr>
                        <td class="px-4 py-3 ui-table-primary"><a href="{{ route('blockchain-anchors.show', $anchor) }}">{{ $anchor->payrollRun->payrollPeriod->period_name }} #{{ $anchor->payrollRun->run_number }}</a></td>
                        <td class="px-4 py-3 text-muted">{{ \App\Services\DisplayLabel::network($anchor->network_name) }}<p class="ui-table-secondary">{{ $anchor->contract_address || str_starts_with($anchor->network_name, 'besu:') ? 'Legacy blockchain proof' : (str_starts_with($anchor->network_name, 'simulated:') ? 'Simulated local proof' : 'Unclassified legacy proof') }}</p></td>
                        <td class="px-4 py-3 text-center">
                            <x-status :value="$anchor->anchor_status" />
                        </td>
                        <td class="px-4 py-3 text-muted"><x-local-time :value="$anchor->anchored_at" /><span class="ui-table-secondary">by {{ $anchor->anchoredBy?->username ?? 'unavailable account' }}</span></td>
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs" title="{{ $anchor->payload_hash }}">{{ substr($anchor->payload_hash, 0, 12) }}…</span>
                            <x-button class="ui-button-compact ml-2" data-copy="{{ $anchor->payload_hash }}" aria-label="Copy hash of {{ $anchor->payrollRun->payrollPeriod->period_name }} #{{ $anchor->payrollRun->run_number }}" hidden><span data-copy-label aria-live="polite">Copy</span></x-button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No anchored payroll yet.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <div class="mt-4">{{ $anchors->links() }}</div>
@endsection
