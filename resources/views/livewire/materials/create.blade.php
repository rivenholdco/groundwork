<section class="mx-auto w-full max-w-2xl">
    <flux:heading size="xl" level="1">{{ __('Add material') }}</flux:heading>
    <flux:text class="mt-1">{{ __('Your tutor will only use what you add here.') }}</flux:text>

    <form wire:submit="save" class="mt-8 space-y-6" x-data="{ uploading: false }"
        x-on:livewire-upload-start="uploading = true"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-cancel="uploading = false"
        x-on:livewire-upload-error="uploading = false">
        <flux:radio.group wire:model="source" variant="segmented" :label="__('What do you have?')">
            <flux:radio value="pdf" :label="__('PDF file')" />
            <flux:radio value="text" :label="__('Text or notes')" />
        </flux:radio.group>

        <div wire:show="source === 'pdf'">
            <flux:input type="file" wire:model="pdf" accept="application/pdf" :label="__('PDF')"
                :description="__('Up to :pages pages and :size MB. We read the text, then delete the file.', [
                    'pages' => config('groundwork.max_pages'),
                    'size' => config('groundwork.max_upload_kb') / 1024,
                ])" />
            <flux:text size="sm" class="mt-2">
                {{ __('No PDF at hand?') }}
                <flux:link :href="asset('samples/plate-tectonics.pdf')" download>{{ __('Download our sample') }}</flux:link>
            </flux:text>
            <flux:text size="sm" class="mt-2" x-show="uploading" x-cloak role="status">{{ __('Uploading…') }}</flux:text>
        </div>

        <div wire:show="source === 'text'" x-cloak>
            <flux:textarea wire:model="text" rows="12" :label="__('Text or notes')"
                :placeholder="__('Paste at least a few paragraphs.')" />
        </div>

        <flux:input wire:model="title" :label="__('Title (optional)')" maxlength="120" />

        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary" x-bind:disabled="uploading">{{ __('Add material') }}</flux:button>
            <flux:button :href="route('materials.index')" variant="ghost" wire:navigate>{{ __('Cancel') }}</flux:button>
            <flux:text size="sm" wire:loading wire:target="save" role="status">{{ __('Reading your material…') }}</flux:text>
        </div>
    </form>
</section>
