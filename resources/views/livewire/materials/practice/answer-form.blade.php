<form wire:submit="mark" class="mt-6 space-y-4" x-data="voiceAnswer">
    <flux:textarea wire:model="answer" rows="6" maxlength="3000" :label="__('Your answer')"
        :placeholder="__('Use your own words. Spelling does not matter.')" />

    <div class="flex flex-wrap items-center gap-3">
        <flux:button type="submit" variant="primary" :loading="false" x-bind:disabled="state !== 'idle'">{{ __('Mark my answer') }}</flux:button>
        <flux:button icon="microphone" x-cloak x-show="supported && state !== 'recording'" x-bind:disabled="state !== 'idle'" x-on:click="start">{{ __('Speak my answer') }}</flux:button>
        <flux:button icon="stop" variant="danger" x-cloak x-show="state === 'recording'" x-on:click="stop">{{ __('Stop recording') }}</flux:button>
        <span class="text-sm tabular-nums" x-cloak x-show="state === 'recording'" x-text="`${clock(seconds)} / 1:30`" aria-hidden="true"></span>
        <flux:text size="sm" wire:loading wire:target="mark" role="status">{{ __('Comparing your answer with your material…') }}</flux:text>
    </div>

    <div role="status">
        <flux:text size="sm" x-cloak x-show="state === 'recording'">{{ __('Recording. Answer as if you explain it to a friend.') }}</flux:text>
        <flux:text size="sm" x-cloak x-show="state === 'sending'">{{ __('Turning your voice into text…') }}</flux:text>
        <p class="text-sm font-medium" x-cloak x-show="failure === 'microphone'">{{ __('We could not use your microphone. Allow it in your browser, or type your answer.') }}</p>
        <p class="text-sm font-medium" x-cloak x-show="failure === 'upload'">{{ __('Your recording could not be sent. Please try again, or type your answer.') }}</p>
        <flux:error name="recording" />
        @if ($spoken)
            <p class="text-sm font-medium" x-show="state === 'idle'">{{ __('This is what we heard. Correct it if needed, then have it marked.') }}</p>
        @endif
    </div>

    <flux:text size="sm" x-cloak x-show="supported">{{ __('Recordings last up to 90 seconds. Whisper on Groq turns them into text, and then we delete them.') }}</flux:text>
</form>
