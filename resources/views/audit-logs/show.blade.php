@extends('layouts.app')

@section('title', 'Audit event #'.$log->audit_id)
@section('heading', 'Audit event #'.$log->audit_id)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
        <p class="text-sm text-muted">What this event changed. Secrets are redacted.</p>
        <x-button icon="back" href="{{ route('audit-logs.index') }}">Back to audit trail</x-button>
    </div>
    <dl class="ui-card mb-5 grid gap-4 text-sm sm:grid-cols-2">
        <div><dt class="ui-muted-label">Action</dt><dd class="break-words">{{ \App\Services\DisplayLabel::for($log->module) }} / {{ \App\Services\DisplayLabel::for($log->action) }}</dd></div>
        <div><dt class="ui-muted-label">Recorded at</dt><dd><x-local-time :value="$log->created_at" format="M d, Y H:i:s" /></dd></div>
        <div><dt class="ui-muted-label">Recorded by</dt><dd>{{ $after['audit_actor']['username'] ?? $log->user?->username ?? 'System / unavailable user' }}</dd></div>
        <div><dt class="ui-muted-label">Record</dt><dd>{{ \App\Services\DisplayLabel::record($log->record_table, $log->record_id) }}</dd></div>
        @if ($changes['reasons'] !== [])
            <div class="sm:col-span-2"><dt class="ui-muted-label">Reason</dt>@foreach ($changes['reasons'] as $reason)<dd class="break-words">{{ $reason }}</dd>@endforeach</div>
        @endif
        @isset($after['audit_context']['effective_date'])
            <div><dt class="ui-muted-label">Effective date</dt><dd>{{ $after['audit_context']['effective_date'] }}</dd></div>
        @endisset
    </dl>

    @if ($before === null && $after === null)
        <p class="ui-card text-sm text-muted">No values recorded.</p>
    @else
        <section class="min-w-0 space-y-2" aria-labelledby="changes-heading">
            <h2 id="changes-heading" class="text-lg font-semibold">Changes</h2>
            @forelse ($changes['groups'] as $group)
                @php
                    $hasBefore = collect($group['rows'])->contains(fn ($row) => $row['before'] !== null);
                    $hasAfter = collect($group['rows'])->contains(fn ($row) => $row['after'] !== null);
                @endphp
                <details class="min-w-0 rounded-lg border border-line bg-surface px-4 py-2.5" @if ($loop->first || $loop->count <= 3) open @endif>
                    <summary class="cursor-pointer font-semibold">{{ $group['title'] }} <span class="font-normal text-muted">· {{ count($group['rows']) }} {{ Str::plural('value', count($group['rows'])) }}</span></summary>
                    <x-table :label="'Changes for '.$group['title']" class="mt-3">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-table-primary">Field</th>
                                @if ($hasBefore) <th scope="col">Before</th> @endif
                                @if ($hasAfter) <th scope="col">After</th> @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['rows'] as $row)
                                <tr>
                                    <th scope="row" class="ui-table-primary ui-wrap">{{ $row['field'] }}</th>
                                    @if ($hasBefore) <td @class(['ui-wrap tabular-nums', 'text-muted' => $row['before'] === null])>{{ $row['before'] ?? 'Not recorded' }}</td> @endif
                                    @if ($hasAfter) <td @class(['ui-wrap tabular-nums', 'text-muted' => $row['after'] === null])>{{ $row['after'] ?? 'Not recorded' }}</td> @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                    @if ($group['unchanged'] > 0)
                        <p class="mt-2 text-sm text-muted">{{ $group['unchanged'] }} other {{ Str::plural('value', $group['unchanged']) }} unchanged.</p>
                    @endif
                </details>
            @empty
                <p class="ui-card text-sm text-muted">No field values differ between before and after.</p>
            @endforelse
            @if ($changes['unchangedEmployees'] > 0)
                <p class="text-sm text-muted">{{ $changes['unchangedEmployees'] }} employee payroll {{ Str::plural('detail', $changes['unchangedEmployees']) }} with no changed values.</p>
            @endif
        </section>

        <details class="mt-5 rounded-xl border border-line bg-surface p-4">
            <summary class="cursor-pointer text-sm font-semibold">Full recorded values (JSON)</summary>
            <div class="mt-3 grid min-w-0 gap-5 lg:grid-cols-2">
                @foreach (['Before' => $before, 'After' => $after] as $label => $values)
                    <section class="min-w-0" aria-label="{{ $label }} values">
                        <h2 class="mb-3 font-semibold">{{ $label }}</h2>
                        @if ($values === null)
                            <p class="text-sm text-muted">No values recorded.</p>
                        @else
                            <pre tabindex="0" aria-label="{{ $label }} recorded values" class="max-h-[36rem] max-w-full overflow-auto whitespace-pre-wrap break-words text-sm">{{ json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }}</pre>
                        @endif
                    </section>
                @endforeach
            </div>
        </details>
    @endif
@endsection
