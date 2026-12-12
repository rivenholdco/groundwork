@props(['quote', 'passage'])

<figure {{ $attributes->class('border-l-4 border-zinc-300 pl-4 dark:border-zinc-600') }}>
    <blockquote class="break-words text-sm leading-relaxed"><x-highlight>{{ $quote }}</x-highlight></blockquote>
    <figcaption class="mt-1 text-sm">
        <details>
            <summary class="cursor-pointer font-medium">{{ $passage->reference() }} <span class="font-normal underline">{{ __('Read in context') }}</span></summary>
            <p class="mt-2 whitespace-pre-line break-words leading-relaxed">{{ Str::before($passage->content, $quote) }}<x-highlight>{{ $quote }}</x-highlight>{{ Str::after($passage->content, $quote) }}</p>
        </details>
    </figcaption>
</figure>
