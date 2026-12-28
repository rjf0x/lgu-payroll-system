@props(['value', 'symbol' => false, 'fallback' => '—'])

{{-- One rule for amounts: two decimals, aligned digits, and a peso sign wherever no column heading says PHP. --}}
@if ($value === null)
    {{ $fallback }}
@else
    <span {{ $attributes->class(['whitespace-nowrap tabular-nums']) }}>{{ $symbol ? '₱' : '' }}{{ number_format((float) $value, 2) }}</span>
@endif
