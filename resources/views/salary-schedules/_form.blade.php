@php($isEdit = $schedule->exists)

<form
    data-warn-unsaved
    method="POST"
    action="{{ $isEdit ? route('salary-schedules.update', $schedule) : route('salary-schedules.store') }}"
    class="space-y-5 rounded-xl border border-line bg-surface p-6 shadow-sm"

    data-submit-feedback
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-form.input name="schedule_name" label="Schedule Name" :value="$schedule->schedule_name" required />

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-form.input name="effective_from" label="Effective From" type="date" :value="$schedule->effective_from?->toDateString()" required />
        <x-form.input name="effective_to" label="Effective To" type="date" :value="$schedule->effective_to?->toDateString()" />
        <x-form.input name="reference_document" label="Reference Document" :value="$schedule->reference_document" />
        <x-form.select
            name="status"
            label="Status"
            :options="['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive']"
            :selected="$schedule->status"
            required
        />
    </div>

    <x-audit-change-context />

    <div class="flex flex-wrap gap-3">
        <x-button :icon="$isEdit ? 'save' : 'add'" type="submit" variant="primary">
            {{ $isEdit ? 'Save changes' : 'Create schedule' }}
        </x-button>
        <x-button icon="back" href="{{ route('salary-schedules.index') }}">
            Cancel
        </x-button>
    </div>
</form>
