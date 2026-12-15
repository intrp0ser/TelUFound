@props(['notification'])

@php
    $data = $notification->data;
    $unread = $notification->read_at === null;
    $url = $data['url'] ?? route('notifications.index');
    $isSimilarItem = ($data['kind'] ?? null) === 'similar_item' && isset($data['candidate_title'], $data['score_value']);
    $title = $isSimilarItem
        ? __('Ada kandidat barang yang mirip')
        : ($data['title'] ?? __('Notifikasi'));
    $message = $isSimilarItem
        ? __(':title memiliki kemiripan :score% dengan laporan Anda.', ['title' => $data['candidate_title'], 'score' => $data['score_value']])
        : ($data['message'] ?? '');
@endphp

<div class="flex gap-3 border-b border-line py-4 last:border-b-0">
    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full {{ $unread ? 'bg-brand-600' : 'bg-line' }}" aria-hidden="true"></span>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-start justify-between gap-2">
            @if ($unread)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    <button type="submit" class="text-left text-sm font-medium text-ink hover:text-accent">
                        {{ $title }}
                    </button>
                </form>
            @else
                <a href="{{ $url }}" class="text-sm font-medium text-ink hover:text-accent">
                    {{ $title }}
                </a>
            @endif

            <span class="text-xs text-faint">
                {{ $notification->created_at->diffForHumans() }}
            </span>
        </div>

        <p class="mt-1 text-sm leading-relaxed text-muted">
            {{ $message }}
        </p>

        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
            @if ($unread)
                <span class="font-medium text-accent">{{ __('Belum dibaca') }}</span>
            @else
                <span class="text-faint">{{ __('Sudah dibaca') }}</span>
            @endif

            <a href="{{ $url }}" class="font-medium text-accent hover:text-accent-strong">{{ __('Buka') }}</a>
        </div>
    </div>
</div>
