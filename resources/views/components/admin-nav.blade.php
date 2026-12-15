@php
    $links = [
        ['route' => 'admin.dashboard', 'label' => __('Ringkasan')],
        ['route' => 'admin.items.index', 'label' => __('Laporan')],
        ['route' => 'admin.users.index', 'label' => __('Pengguna')],
        ['route' => 'admin.reports.index', 'label' => __('Moderasi')],
    ];
@endphp

<nav aria-label="{{ __('Navigasi panel admin') }}" {{ $attributes->merge(['class' => 'flex flex-wrap gap-1']) }}>
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            class="admin-link {{ request()->routeIs($link['route']) ? 'admin-link-active' : '' }}"
            @if (request()->routeIs($link['route'])) aria-current="page" @endif
        >
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
