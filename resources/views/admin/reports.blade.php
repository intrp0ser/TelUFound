@extends('layouts.admin')

@section('title', __('Moderasi'))
@section('admin_title', __('Moderasi konten'))
@section('admin_description', __('Tanggapi laporan penyalahgunaan dari civitas. Perbarui status, catat keputusan, dan tautkan ke laporan barang terkait.'))
@section('admin')
    @php
        $tabs = [
            ['value' => '', 'label' => __('Semua'), 'count' => $counts['total']],
            ['value' => 'terbuka', 'label' => __('Terbuka'), 'count' => $counts['terbuka']],
            ['value' => 'ditangani', 'label' => __('Ditangani'), 'count' => $counts['ditangani']],
            ['value' => 'selesai', 'label' => __('Selesai'), 'count' => $counts['selesai']],
        ];
    @endphp

    <div class="flex flex-wrap gap-1" role="tablist" aria-label="{{ __('Filter status moderasi') }}">
        @foreach ($tabs as $tab)
            <a
                href="{{ route('admin.reports.index', array_filter(['status' => $tab['value']])) }}"
                class="inline-flex min-h-9 items-center gap-2 rounded-lg border px-3 text-sm font-medium transition-colors {{ $status === $tab['value'] ? 'border-line bg-raised text-ink' : 'border-transparent text-muted hover:bg-raised hover:text-ink' }}"
                @if ($status === $tab['value']) aria-current="page" @endif
            >
                {{ $tab['label'] }}
                <span class="text-xs text-faint tabular">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    @if ($reports->isEmpty())
        <div class="mt-6">
            <x-empty-state :title="__('Tidak ada laporan moderasi')" :description="__('Antrean untuk filter ini kosong. Laporan penyalahgunaan baru akan muncul di sini.')">
                <a href="{{ route('admin.reports.index') }}" class="btn-secondary">{{ __('Lihat semua') }}</a>
            </x-empty-state>
        </div>
    @else
        <div class="mt-6 space-y-4">
            @foreach ($reports as $report)
                @php
                    $statusClass = match ($report->status) {
                        'terbuka' => 'badge-pending',
                        'ditangani' => 'badge-lost',
                        default => 'badge-active',
                    };
                    $statusLabel = match ($report->status) {
                        'terbuka' => __('Terbuka'),
                        'ditangani' => __('Ditangani'),
                        default => __('Selesai'),
                    };
                @endphp

                <article class="card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge-found">{{ $report->reason }}</span>
                                <span class="{{ $statusClass }}">{{ $statusLabel }}</span>
                            </div>
                            <p class="mt-2 text-sm font-medium">
                                {{ __('Dilaporkan oleh :name', ['name' => $report->reporter->name]) }}
                                <span class="font-normal text-faint">· {{ $report->created_at->translatedFormat('j M Y, H:i') }}</span>
                            </p>
                        </div>

                        @if ($report->item)
                            <a href="{{ route('items.show', $report->item) }}" class="btn-secondary">{{ __('Buka laporan barang') }}</a>
                        @else
                            <span class="badge-closed">{{ __('Laporan barang telah dihapus') }}</span>
                        @endif
                    </div>

                    <div class="grid gap-5 px-5 py-4 lg:grid-cols-[1.15fr_0.85fr] lg:items-start">
                        <div>
                            @if ($report->item)
                                <p class="text-xs font-medium text-faint">{{ __('Laporan yang dimoderasi') }}</p>
                                <p class="mt-1 text-lg font-medium leading-snug">{{ $report->item->title }}</p>
                                <p class="mt-1 text-xs text-faint">{{ $report->item->category->label() }} · {{ $report->item->location }} · {{ __('oleh :name', ['name' => $report->item->user->name]) }}</p>
                            @endif

                            <div class="mt-3 rounded-lg border border-line bg-raised/50 p-3">
                                <p class="text-xs font-medium text-faint">{{ __('Keterangan pelapor') }}</p>
                                <p class="mt-1 text-sm leading-relaxed">{{ $report->details ?: __('Pelapor tidak menuliskan keterangan tambahan.') }}</p>
                            </div>

                            @if ($report->resolution_note)
                                <div class="mt-3 rounded-lg border border-moss-200 bg-moss-50 p-3">
                                    <p class="text-xs font-medium text-moss-800">{{ __('Catatan penanganan') }}</p>
                                    <p class="mt-1 text-sm leading-relaxed">{{ $report->resolution_note }}</p>
                                    @if ($report->handler)
                                        <p class="mt-1 text-xs text-moss-800">{{ __('Oleh :name', ['name' => $report->handler->name]) }} · {{ $report->updated_at->translatedFormat('j M Y, H:i') }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="rounded-lg border border-line bg-raised/50 p-4">
                            @csrf
                            @method('PUT')

                            <p class="text-sm font-medium">{{ __('Perbarui penanganan') }}</p>

                            <div class="mt-3">
                                <label for="status-{{ $report->id }}" class="label">{{ __('Status') }}</label>
                                <select id="status-{{ $report->id }}" name="status" class="field" required>
                                    <option value="terbuka" @selected($report->status === 'terbuka')>{{ __('Terbuka') }}</option>
                                    <option value="ditangani" @selected($report->status === 'ditangani')>{{ __('Ditangani') }}</option>
                                    <option value="selesai" @selected($report->status === 'selesai')>{{ __('Selesai') }}</option>
                                </select>
                            </div>

                            <div class="mt-3">
                                <label for="note-{{ $report->id }}" class="label">{{ __('Catatan') }}</label>
                                <textarea id="note-{{ $report->id }}" name="note" rows="3" class="field" maxlength="2000" placeholder="{{ __('Tindakan yang diambil, alasan, atau arahan untuk pelapor.') }}">{{ old('note', $report->resolution_note) }}</textarea>
                            </div>

                            <button type="submit" class="btn-primary btn-block mt-3">{{ __('Simpan penanganan') }}</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <x-pagination :paginator="$reports" :noun="__('laporan moderasi')" />
    @endif
@endsection
