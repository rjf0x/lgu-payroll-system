@props(['href', 'active' => false, 'icon' => null])

<a
    href="{{ $href }}"
    data-navigation-link
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge([
        'class' => 'flex min-h-11 items-center gap-3 rounded-md border-l-2 px-3 py-2.5 text-sm '
            .($active ? 'border-gold bg-brand font-semibold text-white hover:bg-brand/90' : 'border-transparent text-on-navy hover:bg-surface/10 hover:text-white'),
    ]) }}
>
    @if ($icon)<x-nav-icon :name="$icon" />@endif
    <span class="min-w-0 flex-1">{{ $slot }}</span>
</a>
