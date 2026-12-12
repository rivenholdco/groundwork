@props(['material'])

@if ($material->page_count)
    {{ trans_choice('PDF, :count page|PDF, :count pages', $material->page_count) }}
@else
    {{ __('Pasted text') }}
@endif
