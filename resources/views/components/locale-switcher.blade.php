@php($currentLocale = app()->getLocale())

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-xs font-medium']) }} role="group" aria-label="{{ __('Pilih bahasa') }}">
    @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
        <form method="POST" action="{{ route('locale.update', $code) }}" class="contents">
            @csrf
            <button
                type="submit"
                @if ($currentLocale === $code) aria-current="true" @endif
                class="inline-flex h-8 items-center rounded-md px-2 transition-colors {{ $currentLocale === $code ? 'bg-raised text-ink' : 'text-faint hover:text-ink' }}"
            >{{ $label }}</button>
        </form>
    @endforeach
</div>
