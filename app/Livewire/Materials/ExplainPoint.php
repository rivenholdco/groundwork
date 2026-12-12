<?php

namespace App\Livewire\Materials;

use App\Actions\ExplainKeyPoint;
use App\Enums\Locale;
use App\Exceptions\AiUnavailable;
use App\Exceptions\UsageLimitReached;
use App\Models\Attempt;
use App\Services\UsageLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "I don't get it": explains one missed idea again, as often as the learner asks.
 */
class ExplainPoint extends Component
{
    #[Locked]
    public Attempt $attempt;

    #[Locked]
    public string $keyPointId;

    /** @var list<array{explanation: string, quote: string, chunk_id: string, page: int|null}> */
    #[Locked]
    public array $explanations = [];

    public function explain(ExplainKeyPoint $explainKeyPoint, UsageLimiter $limiter): void
    {
        $this->authorize('view', $this->attempt->question->topic->material);
        $this->resetValidation();

        try {
            $limiter->aiAction(Auth::user());
            $this->explanations[] = $explainKeyPoint->handle(
                $this->attempt, $this->keyPoint(), array_column($this->explanations, 'explanation'), Locale::current(),
            );
        } catch (UsageLimitReached $e) {
            $this->addError('explanation', $e->getMessage());
        } catch (AiUnavailable $e) {
            report($e);
            $this->addError('explanation', __('There is no other explanation right now. The highlighted line above still has the answer.'));
        }
    }

    /**
     * @return array{id: string, text: string, quote: string, chunk_id: string, page: int|null}
     */
    private function keyPoint(): array
    {
        return collect($this->attempt->question->key_points)->firstOrFail('id', $this->keyPointId);
    }

    public function render(): View
    {
        return view('livewire.materials.explain-point', [
            'passages' => $this->attempt->question->topic->material->passagesBehind($this->explanations),
            'quotesOnScreen' => [$this->keyPoint()['quote'], ...array_column($this->explanations, 'quote')],
        ]);
    }
}
