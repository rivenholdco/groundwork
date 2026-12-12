<?php

namespace App\Livewire\Materials;

use App\Actions\GenerateQuestion;
use App\Actions\MarkAnswer;
use App\Enums\InputType;
use App\Enums\KeyPointStatus;
use App\Enums\Locale;
use App\Exceptions\AiUnavailable;
use App\Exceptions\ProviderFailed;
use App\Exceptions\UsageLimitReached;
use App\Livewire\Concerns\DiscardsUploads;
use App\Models\Attempt;
use App\Models\Material;
use App\Models\Question;
use App\Models\Topic;
use App\Services\Ai\Providers\GroqTranscriber;
use App\Services\Rules\WeakTopicSelector;
use App\Services\UsageLimiter;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * One question at a time, either on a chosen topic or on whichever topic is weakest.
 */
class Practice extends Component
{
    use DiscardsUploads, WithFileUploads;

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

    /** Whether the answer, or part of it, was spoken. */
    #[Locked]
    public bool $spoken = false;

    public string $answer = '';

    public ?TemporaryUploadedFile $recording = null;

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
        $this->reset('question', 'attempt', 'noWeakTopics', 'questionFailed', 'limitMessage', 'selfMarking', 'spoken', 'answer', 'recording', 'selfMarks');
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

    /**
     * Adds what the learner said to the answer box, where they can correct it before it is marked.
     */
    public function transcribe(GroqTranscriber $transcriber, UsageLimiter $limiter): void
    {
        $this->authorize('view', $this->material);

        if ($this->recording === null || $this->question === null || $this->attempt !== null || $this->selfMarking) {
            return;
        }

        try {
            $this->validate(['recording' => [
                'file', 'mimetypes:'.implode(',', array_keys(GroqTranscriber::EXTENSIONS)), 'max:'.config()->integer('groundwork.max_recording_kb'),
            ]], ['recording' => __('We could not read this recording. Please type your answer.')]);

            $limiter->aiAction(Auth::user());
            $heard = $transcriber->transcribe($this->recording->getRealPath(), $this->recording->getMimeType(), $this->question->locale);
            $this->addSpoken($heard);
        } catch (UsageLimitReached $e) {
            $this->addError('recording', $e->getMessage());
        } catch (ProviderFailed) {
            $this->addError('recording', __('We could not turn your recording into text. Please try again, or type your answer.'));
        } finally {
            $this->discard($this->recording);
            $this->reset('recording');
        }
    }

    /**
     * Whisper turns silence into "Thank you.", so very short texts are not added.
     */
    private function addSpoken(string $heard): void
    {
        if ($this->countWords($heard) < self::MIN_WORDS) {
            $this->addError('recording', __('We could not hear an answer. Please try again, or type your answer.'));

            return;
        }

        $this->answer = trim("{$this->answer} {$heard}");
        $this->spoken = true;
        $this->resetValidation();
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
            $this->attempt = $markAnswer->withAi($this->question, Auth::user(), $this->answer, $this->inputType(), Locale::current());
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

        $this->attempt = $markAnswer->bySelf($this->question, Auth::user(), $this->answer, $this->inputType(), $statuses);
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
            if ($this->countWords($value) < self::MIN_WORDS) {
                $fail(__('Please write a bit more, so your answer can be marked.'));
            }
        };
    }

    private function countWords(string $text): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}]+/u', $text);
    }

    private function inputType(): InputType
    {
        return $this->spoken ? InputType::Voice : InputType::Text;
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
