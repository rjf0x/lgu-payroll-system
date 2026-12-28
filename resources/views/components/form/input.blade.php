@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'requiredMarker' => false,
    'step' => null,
    'id' => null,
    'hint' => null,
    'suggestions' => [],
])

@php
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $fieldId = $id ?? str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $description = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $hint ? $fieldId.'-hint' : null, $errors->has($errorKey) ? $fieldId.'-error' : null])));
@endphp

<div class="min-w-0">
    @if ($label)
        <label for="{{ $fieldId }}" class="mb-1.5 block text-sm font-semibold text-ink">
            {{ $label }}@if ($required || $requiredMarker)<span class="text-danger-ink" aria-hidden="true"> *</span><span class="sr-only"> (required)</span>@endif
        </label>
    @endif

    <input
        type="{{ $type }}"
        id="{{ $fieldId }}"
        name="{{ $name }}"
        value="{{ old($errorKey, $value) }}"
        @if ($required) required @endif
        @if ($step) step="{{ $step }}" @endif
        @if (count($suggestions) > 0) list="{{ $fieldId }}-suggestions" @endif
        aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}"
        @if ($description !== '') aria-describedby="{{ $description }}" @endif
        {{ $attributes->except(['aria-describedby', 'aria-invalid'])->class(['ui-field']) }}
    >

    @if (count($suggestions) > 0)
        {{-- Offers values already in use so spelling variants do not split them; anything may still be typed. --}}
        <datalist id="{{ $fieldId }}-suggestions">
            @foreach ($suggestions as $suggestion)
                <option value="{{ $suggestion }}">{{ \App\Services\DisplayLabel::for($suggestion) }}</option>
            @endforeach
        </datalist>
    @endif

    <x-form.feedback :name="$errorKey" :id="$fieldId" :hint="$hint" />
</div>
