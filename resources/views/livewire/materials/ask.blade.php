<div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
    <flux:heading size="lg" level="2">{{ __('Ask your material') }}</flux:heading>
    <flux:text class="mt-1">{{ __('You get an answer with its source, or an honest "not covered".') }}</flux:text>

    <form wire:submit="ask" class="mt-4 space-y-3">
        <flux:input wire:model="question" maxlength="500" autocomplete="off" :label="__('Your question')" />

        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary">{{ __('Ask') }}</flux:button>
            <flux:text size="sm" wire:loading wire:target="ask" role="status">{{ __('Searching your material…') }}</flux:text>
        </div>
    </form>

    @if ($answered)
        <div class="mt-6 border-t border-zinc-200 pt-6 dark:border-zinc-700" role="status" wire:loading.remove wire:target="ask" wire:key="{{ $answered->id }}">
            <flux:text class="break-words">{{ $answered->question }}</flux:text>

            @if (! $answered->covered)
                <p class="mt-2 text-lg font-medium">{{ __('This isn\'t covered in your material.') }}</p>
                <flux:text class="mt-1">{{ __('Your tutor only answers from what you added, so it will not guess.') }}</flux:text>
            @elseif ($answered->answer === null)
                <p class="mt-2 font-medium">{{ __('There is no AI answer right now. These parts of your material come closest:') }}</p>
                @foreach ($answered->quotes as $quote)
                    <figure class="mt-3 border-l-4 border-zinc-300 pl-4 dark:border-zinc-600">
                        <blockquote class="whitespace-pre-line break-words text-sm leading-relaxed">{{ $quote['quote'] }}</blockquote>
                        <figcaption class="mt-1 text-sm font-medium">{{ $passages[$quote['chunk_id']]->reference() }}</figcaption>
                    </figure>
                @endforeach
            @else
                <p class="mt-2 whitespace-pre-line break-words leading-relaxed">{{ $answered->answer }}</p>
                @foreach ($answered->quotes as $quote)
                    <x-material-quote class="mt-3" :quote="$quote['quote']" :passage="$passages[$quote['chunk_id']]" />
                @endforeach
            @endif
        </div>
    @endif
</div>
