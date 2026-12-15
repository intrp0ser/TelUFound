@props(['title', 'description' => null])

<div class="rounded-xl border border-dashed border-line bg-surface px-6 py-12 text-center">
    <svg class="mx-auto h-8 w-8 text-faint" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <path d="M7 3.5h12.5L25 9v19.5H7z" stroke="currentColor" stroke-width="1.5"/>
        <circle cx="11" cy="9" r="1.75" stroke="currentColor" stroke-width="1.5"/>
        <path d="M12 17h8M12 21h5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
    </svg>

    <h3 class="mt-4 text-lg">{{ $title }}</h3>

    @if ($description)
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted">{{ $description }}</p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
