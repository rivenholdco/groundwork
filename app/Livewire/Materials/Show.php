<?php

namespace App\Livewire\Materials;

use App\Actions\FindTopics;
use App\Enums\Locale;
use App\Enums\MaterialStatus;
use App\Enums\TopicSource;
use App\Models\Material;
use App\Models\Topic;
use App\Services\Rules\WeakTopicSelector;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public Material $material;

    public function mount(Material $material): void
    {
        $this->authorize('view', $material);
    }

    /**
     * Runs right after the page opens, so the learner watches the progress instead of a blank page.
     */
    public function findTopics(FindTopics $findTopics): void
    {
        $this->authorize('view', $this->material);

        $findTopics->handle($this->material, Locale::current());
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->material);

        $this->material->delete();

        $this->redirectRoute('materials.index', navigate: true);
    }

    public function render(WeakTopicSelector $selector): View
    {
        $topics = $this->material->topics()->with(['chunks:id,position,page', 'attempts'])->get();

        return view('livewire.materials.show', [
            'isReady' => $this->material->status === MaterialStatus::Ready,
            'topics' => $topics,
            'weakTopics' => $selector->weakest($topics),
            'dueTopics' => $topics->filter(fn (Topic $topic): bool => $topic->isDueForReview())->sortBy('next_review_at'),
            'groupedByPage' => $topics->contains('source', TopicSource::PagesFallback),
            'chunks' => $this->material->chunks()->get(['id', 'material_id', 'position', 'page', 'content']),
        ])->title($this->material->title);
    }
}
