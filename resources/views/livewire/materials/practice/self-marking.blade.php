<form wire:submit="saveSelfMarks" class="mt-6 space-y-4">
    <div role="status">
        <p class="font-medium">{{ __('The AI cannot mark right now, so check your answer yourself.') }}</p>
        <flux:text class="mt-1">{{ __('A full answer has these points. Which ones did you cover?') }}</flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:text size="sm" class="font-medium">{{ __('Your answer') }}</flux:text>
        <p class="mt-1 whitespace-pre-line break-words">{{ $answer }}</p>
    </div>

    @foreach ($question->key_points as $point)
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" wire:key="self-{{ $point['id'] }}">
            <flux:radio.group wire:model="selfMarks.{{ $point['id'] }}" :label="$point['text']">
                @foreach (\App\Enums\KeyPointStatus::cases() as $status)
                    <flux:radio :value="$status->value" :label="$status->label()" />
                @endforeach
            </flux:radio.group>
            <x-material-quote class="mt-4" :quote="$point['quote']" :passage="$passages[$point['chunk_id']]" />
        </div>
    @endforeach

    <flux:button type="submit" variant="primary">{{ __('Save my marks') }}</flux:button>
</form>
