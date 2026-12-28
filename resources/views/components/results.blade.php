@props(['items', 'filtered' => false])

{{-- An empty section is described by its own table, so only an empty filter result needs a line here. --}}
@if ($items->total() || $filtered)
    <p {{ $attributes->class(['mb-3 text-sm text-muted']) }}>
        @if ($items->total())
            Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }} records.
        @else
            No matching records. Try changing or resetting the filters.
        @endif
    </p>
@endif
