<?php

namespace App\Livewire\Materials;

use App\Actions\GenerateQuestion;
use App\Actions\MarkAnswer;
use App\Enums\InputType;
use App\Enums\KeyPointStatus;
use App\Enums\Locale;
use App\Exceptions\AiUnavailable;
use App\Exceptions\UsageLimitReached;
use App\Models\Attempt;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use App\Services\Rules\WeakTopicSelector;
use App\Services\UsageLimiter;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One question at a time, either on a chosen topic or on whichever topic is weakest.
 */
class Practice extends Component
{
    private const MIN_WORDS = 3;

    #[Locked]
    public Material $material;

    /** Null means "practise my weak topics". */
    #[Locked]
    public ?string $chosenTopicId = null;

    #[Locked]
    public ?string $currentTopicId = null;

    #[Locked]
    public ?Question $question = null;

    #[Locked]
    public ?Attempt $attempt = null;

    #[Locked]
    public bool $noWeakTopics = false;

    #[Locked]
    public bool $questionFailed = false;

    #[Locked]
    public ?string $limitMessage = null;

    #[Locked]
    public bool $selfMarking = false;

    public string $answer = '';

    /** @var array<string, string> a key point status for each key point id */
    public array $selfMarks = [];

    public function mount(Material $material, ?string $topic = null): void
    {
        $this->authorize('view', $material);

        $this->chosenTopicId = $topic === null ? null : $material->topics()->findOrFail($topic)->id;
    }

    public function nextQuestion(WeakTopicSelector $selector, GenerateQuestion $generateQuestion, UsageLimiter $limiter): void
    {
        $this->authorize('view', $this->material);
        $this->reset('question', 'attempt', 'noWeakTopics', 'questionFailed', 'limitMessage', 'selfMarking', 'answer', 'selfMarks');
        $this->resetValidation();

        $topic = $this->nextTopic($selector);

        if ($topic === null) {
            $this->noWeakTopics = true;

            return;
        }

        $this->currentTopicId = $topic->id;

        try {
            $limiter->aiAction(Auth::user());
            $this->question = $generateQuestion->handle($topic, Locale::current());
        } catch (UsageLimitReached $e) {
            $this->limitMessage = $e->getMessage();
        } catch (AiUnavailable) {
            $this->questionFailed = true;
        }
    }

    public function mark(MarkAnswer $markAnswer, UsageLimiter $limiter): void
    {
        $this->authorize('view', $this->material);

        if ($this->question === null || $this->attempt !== null) {
            return;
        }

        $this->validate(['answer' => ['required', 'string', 'max:3000', $this->hasEnoughWords()]]);

        try {
            $limiter->aiAction(Auth::user());
            $this->attempt = $markAnswer->withAi($this->question, Auth::user(), $this->answer, InputType::Text, Locale::current());
        } catch (UsageLimitReached $e) {
            $this->addError('answer', $e->getMessage());
        } catch (AiUnavailable) {
            $this->selfMarking = true;
        }
    }

    public function saveSelfMarks(MarkAnswer $markAnswer): void
    {
        $this->authorize('view', $this->material);

        if ($this->question === null || $this->attempt !== null || ! $this->selfMarking) {
            return;
        }

        $ids = array_column($this->question->key_points, 'id');

        $this->validate(
            array_fill_keys(array_map(fn (string $id): string => "selfMarks.{$id}", $ids), ['required', Rule::enum(KeyPointStatus::class)]),
            ['required' => __('Choose one.')],
        );

        $statuses = array_map(KeyPointStatus::from(...), array_intersect_key($this->selfMarks, array_flip($ids)));

        $this->attempt = $markAnswer->bySelf($this->question, Auth::user(), $this->answer, InputType::Text, $statuses);
        $this->selfMarking = false;
    }

    private function nextTopic(WeakTopicSelector $selector): ?Topic
    {
        if ($this->chosenTopicId !== null) {
            return $this->material->topics()->findOrFail($this->chosenTopicId);
        }

        $next = $selector->next($this->material->topics()->with('attempts')->get(), $this->currentTopicId);

        return $next === null ? null : $this->material->topics()->findOrFail($next->id);
    }

    /**
     * Stops "idk" before it costs an AI call.
     */
    private function hasEnoughWords(): Closure
    {
        return function (string $attribute, string $value, Closure $fail): void {
            if (preg_match_all('/[\p{L}\p{N}]+/u', $value) < self::MIN_WORDS) {
                $fail(__('Please write a bit more, so your answer can be marked.'));
            }
        };
    }

    public function render(): View
    {
        $quotes = $this->attempt !== null || $this->selfMarking
            ? [...($this->question->key_points ?? []), ...($this->attempt->misconceptions ?? [])]
            : [];

        return view('livewire.materials.practice', [
            'topic' => $this->currentTopicId === null
                ? null
                : $this->material->topics()->with('attempts')->find($this->currentTopicId),
            'passages' => $this->material->passagesBehind($quotes),
        ])->title(__('Practise'));
    }
}
