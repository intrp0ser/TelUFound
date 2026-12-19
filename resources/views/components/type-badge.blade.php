@props(['type'])

@php
    $isLost = $type === \App\Enums\ItemType::Lost;
@endphp

<span {{ $attributes->merge(['class' => $isLost ? 'badge-lost' : 'badge-found']) }}>
    <x-icon :name="$isLost ? 'search' : 'tag'" class="size-3.5" />
    {{ $type->label() }}
</span>
