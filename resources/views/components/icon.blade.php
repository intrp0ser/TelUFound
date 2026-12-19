@props(['name'])
<svg {{ $attributes->merge(['class' => 'ui-icon shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('pin')
            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.75"/>
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>
            @break
        @case('mail')
            <rect x="2" y="4.5" width="20" height="15" rx="3"/><path d="m3 6 9 7 9-7"/>
            @break
        @case('lock')
            <rect x="4.5" y="10" width="15" height="11" rx="2.5"/><path d="M7.5 10V7a4.5 4.5 0 1 1 9 0v3M12 14v3"/>
            @break
        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
            @break
        @case('eye-off')
            <path d="M3 3l18 18M10 5a10 10 0 0 1 2-.2c6.5 0 10 7.2 10 7.2s-.9 2-3 3.8M6 6.9C3.3 9 2 12 2 12s3.5 7 10 7c1.8 0 3.3-.5 4.7-1.3M10 10a3 3 0 0 0 4 4"/>
            @break
        @case('arrow')
            <path d="M4 12h16m-6-6 6 6-6 6"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>
            @break
        @case('tag')
            <path d="M3 3h9l10 10-9 9L3 12Z"/><circle cx="8" cy="8" r="1.3"/>
            @break
        @case('filter')
            <path d="M3 7h5m4 0h9M3 17h9m4 0h5"/><circle cx="10" cy="7" r="2.5"/><circle cx="14" cy="17" r="2.5"/>
            @break
        @case('check')
            <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
            @break
        @case('camera')
            <path d="M3 7h4l2-3h6l2 3h4a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="4"/>
            @break
    @endswitch
</svg>
