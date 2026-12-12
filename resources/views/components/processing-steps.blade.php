@props(['passages'])

<ol {{ $attributes->class('space-y-3 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700') }} role="status">
    <li class="flex items-center gap-3">
        <flux:icon.check-circle variant="solid" class="size-5 text-emerald-600 dark:text-emerald-400" />
        <span>{{ trans_choice('Read your material: :count passage|Read your material: :count passages', $passages) }}</span>
    </li>
    <li class="flex items-center gap-3 font-medium">
        <flux:icon.loading class="size-5" />
        <span>{{ __('Finding the topics in it. This takes a few seconds.') }}</span>
    </li>
</ol>
