@php($isFirstLoad = ! $question && ! $noWeakTopics && ! $questionFailed && ! $limitMessage)

<section class="mx-auto w-full max-w-2xl" @if ($isFirstLoad) wire:init="nextQuestion" @endif>
    <flux:link :href="route('materials.show', $material)" variant="subtle" class="text-sm" wire:navigate>← {{ $material->title }}</flux:link>

    <flux:heading size="xl" level="1" class="mt-3 break-words">
        {{ $topic->title ?? ($chosenTopicId ? __('Practise') : __('Practise my weak topics')) }}
    </flux:heading>

    <div class="mt-6" wire:loading.remove wire:target="nextQuestion">
        @if ($noWeakTopics)
            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <p class="font-medium">{{ __('You have no weak topics right now.') }}</p>
                <flux:text class="mt-1">{{ __('A topic lands here when your recent answers on it score below 60.') }}</flux:text>
                <flux:button class="mt-4" variant="primary" :href="route('materials.show', $material)" wire:navigate>{{ __('Choose a topic') }}</flux:button>
            </div>
        @elseif ($limitMessage)
            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700" role="alert">
                <p class="font-medium">{{ $limitMessage }}</p>
                <flux:button class="mt-4" variant="primary" wire:click="nextQuestion">{{ __('Try again') }}</flux:button>
            </div>
        @elseif ($questionFailed)
            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700" role="alert">
                <p class="font-medium">{{ __('We could not write a good question for this topic.') }}</p>
                <flux:text class="mt-1">{{ __('We only show questions that are backed by your material, and this one was not.') }}</flux:text>
                <div class="mt-4 flex flex-wrap gap-3">
                    <flux:button variant="primary" wire:click="nextQuestion">{{ __('Try again') }}</flux:button>
                    <flux:button variant="ghost" :href="route('materials.show', $material)" wire:navigate>{{ __('Choose another topic') }}</flux:button>
                </div>
            </div>
        @elseif ($question)
            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <div class="flex flex-wrap gap-2">
                    <flux:badge size="sm">{{ $question->type->label() }}</flux:badge>
                    <flux:badge size="sm">{{ __('Level :level of 3', ['level' => $question->difficulty]) }}</flux:badge>
                </div>
                <p class="mt-3 break-words text-lg font-medium leading-relaxed">{{ $question->prompt }}</p>

                @if ($question->flawed_statement)
                    <blockquote class="mt-4 border-l-4 border-amber-500 pl-4 leading-relaxed">{{ $question->flawed_statement }}</blockquote>
                @endif
            </div>

            @if ($attempt)
                @include('livewire.materials.practice.result')
            @elseif ($selfMarking)
                @include('livewire.materials.practice.self-marking')
            @else
                <form wire:submit="mark" class="mt-6 space-y-4">
                    <flux:textarea wire:model="answer" rows="6" maxlength="3000" :label="__('Your answer')"
                        :placeholder="__('Use your own words. Spelling does not matter.')" />

                    <div class="flex items-center gap-3">
                        <flux:button type="submit" variant="primary">{{ __('Mark my answer') }}</flux:button>
                        <flux:text size="sm" wire:loading wire:target="mark" role="status">{{ __('Comparing your answer with your material…') }}</flux:text>
                    </div>
                </form>
            @endif
        @endif
    </div>

    {{-- The key makes Livewire build a new element, because wire:loading only works on elements that start with it. --}}
    <div wire:key="loading-{{ $isFirstLoad ? 'first' : 'next' }}" class="mt-6 flex items-center gap-3 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700" role="status"
        @unless ($isFirstLoad) wire:loading.flex wire:target="nextQuestion" @endunless>
        <flux:icon.loading class="size-5" />
        <span>{{ __('Writing a question from your material…') }}</span>
    </div>
</section>
