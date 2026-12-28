@extends('layouts.app')

@section('title', 'New Payroll Run')
@section('heading', 'New Payroll Run')

@section('content')
    <form data-warn-unsaved method="POST" action="{{ route('payroll-runs.store') }}" class="space-y-5 rounded-xl border border-line bg-surface p-6 shadow-sm" data-submit-feedback>
        @csrf

        <x-form.select
            name="payroll_period_id"
            label="Payroll Period"
            :options="$periods->mapWithKeys(fn ($p) => [$p->payroll_period_id => $p->period_name.' ('.$p->start_date?->format('M d').' – '.$p->end_date?->format('M d, Y').')'])"
            placeholder="Select a period"
            required
        />
        <x-form.select
            name="run_type"
            label="Run Type"
            :options="['REGULAR' => 'Regular', 'SUPPLEMENTAL' => 'Supplemental', 'ADJUSTMENT' => 'Adjustment']"
            selected="REGULAR"
            required
        />

        <div role="status" data-existing-runs>
            @foreach ($runsByPeriod as $periodId => $existing)
                @php
                    $regular = $existing->where('run_type', 'REGULAR');
                    $isBlocking = $regular->contains(fn ($run) => in_array($run->status, ['PROCESSING', 'PENDING_APPROVAL', 'APPROVED', 'FINALIZED'], true));
                @endphp
                <div data-existing-runs-for="{{ $periodId }}" @if ((string) old('payroll_period_id') !== (string) $periodId) hidden @endif class="rounded-lg border border-warning-border bg-warning-soft p-4 text-sm text-warning-ink">
                    <p class="font-semibold">Payroll already exists for these dates</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($existing as $run)
                            <li>{{ $run->payrollPeriod->period_name }} · Run #{{ $run->run_number }} · {{ \Illuminate\Support\Str::headline(strtolower($run->run_type)) }} · {{ \Illuminate\Support\Str::headline(strtolower($run->status)) }}</li>
                        @endforeach
                    </ul>
                    @if ($regular->isNotEmpty())
                        <p class="mt-2" data-regular-only>
                            {{ $isBlocking
                                ? 'Another regular run for the same employees will be blocked at submission as a duplicate. For extra pay or a correction, choose Supplemental or Adjustment.'
                                : 'Only one regular run for the same employees can be submitted for these dates.' }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>

        <x-form.textarea name="purpose" label="Run purpose / supporting reason" maxlength="2000" hint="Required for supplemental and adjustment runs. Add employees explicitly and enter only the additional compensation or correction." />
        <x-form.select name="replaces_payroll_run_id" label="Replace a returned or rejected regular run (optional)" placeholder="No replacement" :options="$replacements->mapWithKeys(fn ($run) => [$run->getKey() => 'Run #'.$run->run_number.' / '.$run->payrollPeriod->period_name.' / '.$run->status])" />
        <x-form.textarea name="replacement_reason" label="Replacement justification" maxlength="2000" hint="Required for a replacement in the same period. The returned or rejected run is retained as cancelled and the replacement needs fresh approval." />

        <p class="text-xs text-muted">Regular runs use approved payroll inputs. Non-regular runs require explicit amounts, entitlement references, coverage, and confirmed accounting treatment before submission.</p>

        <div class="flex flex-wrap gap-3">
            <x-button icon="add" variant="primary" type="submit">Create run</x-button>
            <x-button icon="back" variant="secondary" href="{{ route('payroll-runs.index') }}">Cancel</x-button>
        </div>
    </form>
@endsection
