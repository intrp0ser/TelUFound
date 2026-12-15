@props(['type' => 'success'])

@php
    $styles = match ($type) {
        'success' => 'border-moss-200 bg-moss-50 text-moss-800',
        'error' => 'border-brand-200 bg-brand-50 text-accent-strong',
        default => 'border-line bg-surface text-ink',
    };
@endphp

<div
    data-alert
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => "flex items-start justify-between gap-4 rounded-lg border px-4 py-3 text-sm font-medium {$styles}"]) }}
>
    <p class="leading-relaxed">{{ $slot }}</p>
    <button type="button" data-dismiss class="shrink-0 text-xs font-medium underline underline-offset-2">
        {{ __('Tutup') }}
    </button>
</div>
