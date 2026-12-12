@props(['topic'])

@if ($topic->review_step > 0)
    <flux:text size="sm" {{ $attributes }}>
        @if ($topic->next_review_at === null)
            {{ __('Reviews done') }}
        @elseif ($topic->isDueForReview())
            {{ __('Next review: today') }}
        @else
            {{ trans_choice('Next review: in :count day|Next review: in :count days', (int) ceil(now()->diffInDays($topic->next_review_at))) }}
        @endif
    </flux:text>
@endif
