@php($marks = collect($attempt->marks)->keyBy('key_point_id'))

<div class="mt-6 space-y-6" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })" role="status">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:text size="sm">{{ $attempt->marked_by === \App\Enums\MarkedBy::Learner ? __('Your score (self-marked)') : __('Your score') }}</flux:text>
            <p class="text-4xl font-semibold tabular-nums">{{ $attempt->score }}<span class="text-lg font-normal text-zinc-500 dark:text-zinc-400"> / 100</span></p>
        </div>
        <div class="w-48">
            <x-mastery :score="$topic->mastery()" :weak="$topic->isWeak()" />
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
        <x-next-review :$topic />
        <flux:text size="sm">{{ __('Next question: level :level of 3', ['level' => $topic->difficulty]) }}</flux:text>
    </div>

    @if ($attempt->feedback)
        <p class="leading-relaxed">{{ $attempt->feedback }}</p>
    @endif

    @foreach ($attempt->misconceptions as $misconception)
        <div class="rounded-xl border border-amber-500 p-4" wire:key="misconception-{{ $loop->index }}">
            <p class="font-medium">{{ __('Your material says something else') }}</p>
            <p class="mt-2"><span class="font-medium">{{ __('You wrote:') }}</span> {{ $misconception['claim'] }}</p>
            <p class="mt-1">{{ $misconception['correction'] }}</p>
            <x-material-quote class="mt-3" :quote="$misconception['quote']" :passage="$passages[$misconception['chunk_id']]" />
        </div>
    @endforeach

    <ul class="space-y-4">
        @foreach ($question->key_points as $point)
            @php($status = \App\Enums\KeyPointStatus::from($marks[$point['id']]['status']))
            <li class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" wire:key="point-{{ $point['id'] }}">
                <x-key-point-status :$status />
                <p class="mt-2 font-medium">{{ $point['text'] }}</p>
                @if ($marks[$point['id']]['comment'])
                    <flux:text class="mt-1">{{ $marks[$point['id']]['comment'] }}</flux:text>
                @endif
                <x-material-quote class="mt-3" :quote="$point['quote']" :passage="$passages[$point['chunk_id']]" />

                @if ($status !== \App\Enums\KeyPointStatus::Covered)
                    <livewire:materials.explain-point :$attempt :key-point-id="$point['id']" :key="$attempt->id.$point['id']" />
                @endif
            </li>
        @endforeach
    </ul>

    <details class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <summary class="cursor-pointer font-medium">{{ __('Your answer') }}</summary>
        <p class="mt-2 whitespace-pre-line break-words">{{ $attempt->answer }}</p>
    </details>

    <div class="flex flex-wrap gap-3">
        <flux:button variant="primary" wire:click="nextQuestion">{{ __('Next question') }}</flux:button>
        <flux:button variant="ghost" :href="route('materials.show', $material)" wire:navigate>{{ __('See all topics') }}</flux:button>
    </div>
</div>
