@props(['title', 'description' => null])

<div class="rounded-xl border border-dashed border-line bg-surface px-6 py-12 text-center">
    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-accent">
        <x-icon name="search" class="size-7" />
    </div>

    <h3 class="mt-4 text-lg">{{ $title }}</h3>

    @if ($description)
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted">{{ $description }}</p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
