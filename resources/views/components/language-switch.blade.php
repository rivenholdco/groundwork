<form method="POST" action="{{ route('locale.update') }}" role="group" aria-label="{{ __('Language') }}"
    {{ $attributes->class('inline-flex overflow-hidden rounded-lg border border-zinc-200 text-sm dark:border-zinc-700') }}>
    @csrf
    @foreach (\App\Enums\Locale::cases() as $locale)
        @php($isCurrent = $locale === \App\Enums\Locale::current())
        <button type="submit" name="locale" value="{{ $locale->value }}" lang="{{ $locale->value }}"
            aria-label="{{ $locale->languageName() }}" title="{{ $locale->languageName() }}" aria-pressed="{{ $isCurrent ? 'true' : 'false' }}"
            @class([
                'cursor-pointer px-3 py-1.5 font-medium uppercase',
                'bg-zinc-800 text-white dark:bg-white dark:text-zinc-900' => $isCurrent,
                'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700' => ! $isCurrent,
            ])>{{ $locale->value }}</button>
    @endforeach
</form>
