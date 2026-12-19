@php($currentLocale = app()->getLocale())

<div {{ $attributes->merge(['class' => 'locale-options inline-flex items-center text-xs font-semibold']) }} role="group" aria-label="{{ __('Pilih bahasa') }}">
    @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
        <form method="POST" action="{{ route('locale.update', $code) }}" class="contents">
            @csrf
            <button
                type="submit"
                @if ($currentLocale === $code) aria-current="true" @endif
                class="inline-flex h-8 items-center rounded-md px-2 transition-colors {{ $currentLocale === $code ? 'bg-brand-50 text-accent' : 'text-faint hover:text-ink' }}"
            >{{ $label }}</button>
        </form>
    @endforeach
</div>
