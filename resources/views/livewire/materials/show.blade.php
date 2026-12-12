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

    <details class="mt-8 rounded-xl border border-zinc-200 dark:border-zinc-700" open>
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
