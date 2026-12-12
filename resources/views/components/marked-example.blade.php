{{-- A real marked answer from the demo. The quote stays in the material's own language. --}}
<figure {{ $attributes->class('rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-800') }}>
    <p class="font-medium leading-relaxed">{{ __('Why does continental rifting lead to the formation of additional fractures and ultimately a rift zone when the crust stretches?') }}</p>
    <p class="mt-3 text-zinc-600 dark:text-zinc-300">{{ __('"The stretched crust cracks, and magma rises through the cracks and makes volcanoes."') }}</p>

    <p class="mt-5 text-3xl font-semibold tabular-nums">50<span class="text-base font-normal text-zinc-500 dark:text-zinc-400"> / 100</span></p>

    <ul class="mt-4 space-y-5">
        <li>
            <x-key-point-status :status="\App\Enums\KeyPointStatus::Covered" />
            <p class="mt-2">{{ __('Magma rises through widening cracks and can erupt to form volcanoes.') }}</p>
        </li>
        <li>
            <x-key-point-status :status="\App\Enums\KeyPointStatus::Missing" />
            <p class="mt-2">{{ __('The rising magma exerts additional pressure on the crust.') }}</p>
            <blockquote class="mt-2 text-sm leading-relaxed" lang="en">
                <x-highlight>The rising magma, whether or not it erupts, puts more pressure on the crust to produce additional fractures and, ultimately, the rift zone.</x-highlight>
            </blockquote>
            <p class="mt-1 text-sm font-medium">{{ __('Page :number', ['number' => 2]) }}</p>
        </li>
    </ul>

    <figcaption class="mt-5 border-t border-zinc-200 pt-4 text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">{{ __('A marked answer from the demo, with the line that was missed.') }}</figcaption>
</figure>
