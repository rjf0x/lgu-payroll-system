@props([
    'action',
    'title',
    'context',
    'consequence',
    'confirm',
    'button' => 'Delete',
    'icon' => 'delete',
])

{{-- A DELETE form that names the record and the consequence before it is submitted. The slot holds extra fields. --}}
<form method="POST" action="{{ $action }}" {{ $attributes }}
    data-confirm data-confirm-title="{{ $title }}" data-confirm-description="{{ $consequence }}" data-confirm-context="{{ $context }}"
    data-confirm-label="{{ $confirm }}" data-confirm-variant="danger"
    onsubmit="return window.payrollConfirmationReady || confirm(this.dataset.confirmDescription + '\n' + this.dataset.confirmContext)"
    data-submit-feedback>
    @csrf
    @method('DELETE')
    {{ $slot }}
    <x-button :icon="$icon" type="submit" variant="danger">{{ $button }}</x-button>
</form>
