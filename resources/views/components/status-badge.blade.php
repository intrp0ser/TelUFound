@props(['status'])

@php
    $class = match ($status) {
        \App\Enums\ItemStatus::Active => 'badge-active',
        \App\Enums\ItemStatus::Completed => 'badge-completed',
        \App\Enums\ItemStatus::Closed => 'badge-closed',
    };
@endphp

<span {{ $attributes->merge(['class' => $class]) }}>
    {{ $status->label() }}
</span>
