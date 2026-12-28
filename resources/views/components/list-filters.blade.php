@props(['action', 'label', 'filters' => [], 'statuses' => [], 'keep' => []])

{{-- The search and status filter of a list page. "keep" carries a filter set elsewhere, such as the employee. --}}
@php
    $keep = array_filter($keep);
    $reset = $keep === [] ? $action : $action.'?'.http_build_query($keep);
@endphp

<form method="GET" action="{{ $action }}" role="search" class="no-print mb-4 flex min-w-0 flex-wrap items-end gap-3">
    @foreach ($keep as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <div class="w-full min-w-0 sm:w-80">
        <x-form.input name="q" id="list-search" :label="$label" type="search" maxlength="100" :value="$filters['q'] ?? ''" />
    </div>
    @if ($statuses !== [])
        <div class="w-full sm:w-48">
            <x-form.select name="status" id="list-status" label="Status" :options="$statuses" :selected="$filters['status'] ?? ''" placeholder="All statuses" />
        </div>
    @endif
    <x-button icon="search" type="submit">Search</x-button>
    @if (array_filter($filters) !== [])
        <x-button icon="reset" :href="$reset">Reset</x-button>
    @endif
</form>
