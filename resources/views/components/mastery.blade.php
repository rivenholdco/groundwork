@props(['score', 'weak'])

<div {{ $attributes }}>
    <div class="flex items-center justify-between gap-2 text-sm">
        <span>{{ $score === null ? __('Not practised yet') : __('Mastery: :score%', ['score' => $score]) }}</span>
        @if ($weak)
            <flux:badge size="sm" color="amber">{{ __('Weak') }}</flux:badge>
        @endif
    </div>
    <div class="mt-1 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700" aria-hidden="true">
        <div @class(['h-full rounded-full', 'bg-amber-500' => $weak, 'bg-emerald-600 dark:bg-emerald-500' => ! $weak]) style="width: {{ $score ?? 0 }}%"></div>
    </div>
</div>
