@props(['type'])

@php
    $isLost = $type === \App\Enums\ItemType::Lost;
@endphp

<span {{ $attributes->merge(['class' => $isLost ? 'badge-lost' : 'badge-found']) }}>
    {{ $type->label() }}
</span>
