<div class="mt-4">
    <div role="status" class="space-y-4">
        @foreach ($explanations as $explanation)
            <div wire:key="explanation-{{ $loop->index }}" class="rounded-lg bg-zinc-100 p-4 dark:bg-zinc-700/50">
                <p class="leading-relaxed">{{ $explanation['explanation'] }}</p>
                {{-- A line the learner can already see above is not repeated. --}}
                @unless (in_array($explanation['quote'], array_slice($quotesOnScreen, 0, $loop->iteration), true))
                    <x-material-quote class="mt-3" :quote="$explanation['quote']" :passage="$passages[$explanation['chunk_id']]" />
                @endunless
            </div>
        @endforeach
    </div>

    <flux:error name="explanation" />

    <flux:button size="sm" icon="light-bulb" wire:click="explain" @class(['mt-4' => $explanations !== []])>{{ __('Explain it another way') }}</flux:button>
</div>
