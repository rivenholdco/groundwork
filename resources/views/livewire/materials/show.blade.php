<section class="mx-auto w-full max-w-4xl">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <flux:heading size="xl" level="1" class="break-words">{{ $material->title }}</flux:heading>
            <flux:text class="mt-1"><x-material-details :$material /></flux:text>
        </div>

        @can('delete', $material)
            <flux:button
                size="sm" icon="trash"
                wire:click="delete"
                wire:confirm="{{ __('Delete this material and all its questions, answers and progress?') }}"
            >{{ __('Delete') }}</flux:button>
        @endcan
    </div>

    @unless ($isReady)
        <x-processing-steps class="mt-8" wire:init="findTopics" :passages="$chunks->count()" />
    @else
        @if ($weakTopics->isNotEmpty())
            <div class="mt-8 rounded-xl border border-amber-500 p-6">
                <flux:heading size="lg" level="2">{{ __('Your weak topics') }}</flux:heading>
                <ol class="mt-4 space-y-3">
                    @foreach ($weakTopics as $topic)
                        <li wire:key="weak-{{ $topic->id }}" class="flex items-baseline justify-between gap-4">
                            <span class="min-w-0 break-words">{{ $topic->title }}</span>
                            <span class="shrink-0 font-medium tabular-nums">{{ $topic->mastery() }}%</span>
                        </li>
                    @endforeach
                </ol>
                <flux:button class="mt-5" variant="primary" :href="route('materials.practice', $material)" wire:navigate>{{ __('Practise my weak topics') }}</flux:button>
            </div>
        @endif

        <flux:heading size="lg" level="2" class="mt-10">{{ __('Topics') }}</flux:heading>

        @if ($groupedByPage)
            <flux:text class="mt-1">{{ __('The AI could not name the topics this time, so they are grouped by page. Practising works the same.') }}</flux:text>
        @endif

        <ol class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($topics as $topic)
                <li wire:key="{{ $topic->id }}" class="flex flex-col rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <h3 class="font-medium">{{ $topic->title }}</h3>
                    <flux:text class="mt-1">{{ $topic->summary }}</flux:text>
                    <flux:text size="sm" class="mt-3 font-medium">{{ $topic->reference() }}</flux:text>
                    <x-mastery class="mt-auto pt-4" :score="$topic->mastery()" :weak="$topic->isWeak()" />
                    <flux:button size="sm" class="mt-4" :href="route('materials.practice', [$material, $topic])" wire:navigate>{{ __('Practise') }}</flux:button>
                </li>
            @endforeach
        </ol>
    @endunless

    @if ($isReady)
        <div class="mt-10">
            <livewire:materials.ask :$material />
        </div>
    @endif

    <details class="mt-10 rounded-xl border border-zinc-200 dark:border-zinc-700">
        <summary class="cursor-pointer p-4 font-medium">
            {{ trans_choice('What your tutor can read: :count passage|What your tutor can read: :count passages', $chunks->count()) }}
        </summary>

        <ol class="divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($chunks as $chunk)
                <li wire:key="{{ $chunk->id }}" class="p-4">
                    <flux:text size="sm" class="font-medium">{{ $chunk->reference() }}</flux:text>
                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed">{{ $chunk->content }}</p>
                </li>
            @endforeach
        </ol>
    </details>
</section>
