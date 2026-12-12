@props(['status'])

<flux:badge size="sm" :color="$status->color()" :icon="$status->icon()">{{ $status->label() }}</flux:badge>
