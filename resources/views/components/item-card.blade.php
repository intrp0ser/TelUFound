@props(['item'])

@php
    $image = $item->images->first();
@endphp

<article class="group overflow-hidden rounded-xl border border-line bg-surface transition-colors hover:border-ink/20">
    <a href="{{ route('items.show', $item) }}" class="block">
        <div class="relative {{ $image ? 'aspect-[4/3]' : 'h-28' }} overflow-hidden bg-raised">
            @if ($image)
                <img
                    src="{{ Storage::disk('public')->url($image->thumbnail_path) }}"
                    alt="Foto {{ $item->title }}"
                    class="h-full w-full object-cover"
                    loading="lazy"
                    decoding="async"
                >
            @else
                <div class="flex h-full flex-col items-center justify-center gap-2 text-faint">
                    <svg class="h-7 w-7" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <path d="M7 3.5h12.5L25 9v19.5H7z" stroke="currentColor" stroke-width="1.5"/>
                        <circle cx="11" cy="9" r="1.75" stroke="currentColor" stroke-width="1.5"/>
                    </svg>
                    <span class="text-xs font-medium">{{ __('Tanpa foto') }}</span>
                </div>
            @endif

            <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                <x-type-badge :type="$item->type" />
                @if ($item->status !== \App\Enums\ItemStatus::Active)
                    <x-status-badge :status="$item->status" />
                @endif
            </div>
        </div>

        <div class="p-5">
            <p class="text-xs text-faint">
                {{ $item->category->label() }}
                <span aria-hidden="true">·</span>
                {{ $item->location }}
            </p>

            <h3 class="mt-1.5 line-clamp-2 text-lg font-medium leading-snug group-hover:text-accent">
                {{ $item->title }}
            </h3>

            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-muted">
                {{ $item->description }}
            </p>

            <div class="mt-4 text-xs text-faint">
                <time datetime="{{ $item->occurred_at?->toDateString() }}">
                    {{ $item->occurred_at?->translatedFormat('j M Y') }}
                </time>
            </div>
        </div>
    </a>
</article>
