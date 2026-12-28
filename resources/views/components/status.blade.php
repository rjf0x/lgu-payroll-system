@props(['value'])

@php
    $status = strtoupper((string) $value);
    $tone = match ($status) {
        'APPROVED', 'OPEN', 'PROCESSING' => 'status-info',
        'ACTIVE', 'FINALIZED', 'PUBLISHED', 'CONFIRMED', 'ANCHORED' => 'status-success',
        'MATCH', 'VERIFIED', 'BLOCKCHAIN_VERIFIED' => 'status-verified',
        'MISMATCH', 'INVALID_EVIDENCE', 'UNVERIFIED', 'BLOCKCHAIN_UNVERIFIED' => 'status-unverified',
        'RETURNED' => 'status-returned',
        'PENDING', 'PENDING_APPROVAL', 'WITHDRAWN', 'QUEUED', 'SUBMITTED', 'RECONCILING', 'UNAVAILABLE', 'NOT_REGISTERED', 'NEEDS_INPUT', 'NEEDS_CONFIRMATION', 'NEEDS_RECOMPUTATION' => 'status-warning',
        'REJECTED', 'FAILED', 'CANCELLED', 'CONFLICT' => 'status-danger',
        default => 'status-muted',
    };
    $label = \App\Services\DisplayLabel::status((string) $value);
@endphp

<span {{ $attributes->class(['ui-status-badge', $tone]) }}>
    {{ $label }}
</span>
