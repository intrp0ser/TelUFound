@props(['notification'])

@php
    $data = $notification->data;
    $unread = $notification->read_at === null;
    $isSimilarItem = ($data['kind'] ?? null) === 'similar_item' && isset($data['candidate_title'], $data['score_value']);
    $title = $isSimilarItem
        ? __('Ada kandidat barang yang mirip')
        : ($data['title'] ?? __('Notifikasi'));
    $message = $isSimilarItem
        ? __(':title memiliki kemiripan :score% dengan laporan Anda.', ['title' => $data['candidate_title'], 'score' => $data['score_value']])
        : ($data['message'] ?? '');
@endphp

<form method="POST" action="{{ route('notifications.read', $notification) }}" class="flex gap-3 border-b border-line py-4 last:border-b-0">
    @csrf
    <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-xl {{ $unread ? 'bg-brand-50 text-accent' : 'bg-raised text-faint' }}">
        <x-icon :name="$isSimilarItem ? 'search' : 'mail'" class="size-4" />
    </span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <button type="submit" class="text-left text-sm font-medium text-ink hover:text-accent">
                {{ $title }}
            </button>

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

            <button type="submit" class="font-medium text-accent hover:text-accent-strong">{{ __('Buka') }}</button>
        </div>
    </div>
</form>
