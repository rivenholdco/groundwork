@props(['quote', 'passage'])

<figure {{ $attributes->class('border-l-4 border-zinc-300 pl-4 dark:border-zinc-600') }}>
    <blockquote class="break-words text-sm leading-relaxed">“{{ $quote }}”</blockquote>
    <figcaption class="mt-1 text-sm">
        <details>
            <summary class="cursor-pointer font-medium">{{ $passage->reference() }} <span class="font-normal underline">{{ __('Read in context') }}</span></summary>
            <p class="mt-2 whitespace-pre-line break-words leading-relaxed">{{ Str::before($passage->content, $quote) }}<mark class="bg-amber-200 text-zinc-900">{{ $quote }}</mark>{{ Str::after($passage->content, $quote) }}</p>
        </details>
    </figcaption>
</figure>
