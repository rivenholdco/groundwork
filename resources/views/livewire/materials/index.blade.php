<section class="mx-auto w-full max-w-4xl">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('My materials') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Everything your tutor knows comes from here.') }}</flux:text>
        </div>

        @if ($materials->isNotEmpty())
            <flux:button :href="route('materials.create')" variant="primary" icon="plus" wire:navigate>{{ __('Add material') }}</flux:button>
        @endif
    </div>

    @if ($materials->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:heading>{{ __('No materials yet') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Add a PDF or paste your notes to start practising.') }}</flux:text>
            <flux:button :href="route('materials.create')" variant="primary" icon="plus" class="mt-6" wire:navigate>{{ __('Add material') }}</flux:button>
        </div>
    @else
        <ul class="mt-8 divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($materials as $material)
                <li wire:key="{{ $material->id }}" class="flex items-center gap-4 p-4">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('materials.show', $material) }}" class="block truncate font-medium hover:underline" wire:navigate>{{ $material->title }}</a>
                        <flux:text size="sm">
                            <x-material-details :$material /> · {{ $material->created_at->diffForHumans() }}
                        </flux:text>
                    </div>

                    @can('delete', $material)
                        <flux:button
                            variant="ghost" size="sm" icon="trash"
                            :aria-label="__('Delete :title', ['title' => $material->title])"
                            wire:click="delete('{{ $material->id }}')"
                            wire:confirm="{{ __('Delete this material and all its questions, answers and progress?') }}"
                        />
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
</section>
