@props(['item'])

@php($image = $item->images->first())

<article class="report-card card group h-full overflow-hidden">
    <a href="{{ route('items.show', $item) }}" class="flex h-full flex-col focus-visible:outline-offset-[-3px]">
        <div class="relative aspect-[4/3] overflow-hidden bg-raised sm:aspect-[16/10]">
            @if ($image)
                <img src="{{ Storage::disk('public')->url($image->thumbnail_path) }}"
                    alt="{{ __('Foto :title', ['title' => $item->title]) }}"
                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                    loading="lazy" decoding="async">
            @else
                <div class="flex h-full flex-col items-center justify-center gap-2 text-faint">
                    <x-icon name="camera" class="size-7" />
                    <span class="text-xs font-medium">{{ __('Tanpa foto') }}</span>
                </div>
            @endif
            <div class="absolute left-2 top-2 flex flex-wrap gap-1 sm:left-4 sm:top-4">
                <x-type-badge :type="$item->type" />
                @if ($item->status !== \App\Enums\ItemStatus::Active)
                    <x-status-badge :status="$item->status" />
                @endif
            </div>
        </div>

        <div class="flex flex-1 flex-col p-3 sm:p-5">
            <p class="text-[11px] font-medium text-faint sm:text-xs">{{ $item->category->label() }}</p>
            <h3 class="mt-1 line-clamp-2 text-sm leading-snug group-hover:text-accent sm:text-lg">{{ $item->title }}</h3>
            <p class="mt-2 hidden text-sm leading-relaxed text-muted sm:line-clamp-2">{{ $item->description }}</p>
            <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-3 text-[11px] text-muted sm:pt-5 sm:text-xs">
                <span class="inline-flex min-w-0 items-center gap-1">
                    <x-icon name="pin" class="size-4 text-accent" />
                    <span class="truncate">{{ $item->location }}</span>
                </span>
                <time class="inline-flex items-center gap-1" datetime="{{ $item->occurred_at?->toDateString() }}">
                    <x-icon name="calendar" class="size-4" />
                    {{ $item->occurred_at?->translatedFormat('j M Y') }}
                </time>
            </div>
        </div>
    </a>
</article>
