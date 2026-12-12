<?php

namespace App\Livewire\Materials;

use App\Actions\AskMaterial;
use App\Enums\Locale;
use App\Exceptions\AiUnavailable;
use App\Models\Material;
use App\Models\TutorQuestion;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Ask your material". Only this visitor's latest question is shown, because the demo account is shared.
 */
class Ask extends Component
{
    #[Locked]
    public Material $material;

    #[Locked]
    public ?TutorQuestion $answered = null;

    public string $question = '';

    public function ask(AskMaterial $askMaterial): void
    {
        $this->authorize('view', $this->material);
        $this->reset('answered');
        $this->validate(['question' => ['required', 'string', 'min:3', 'max:500']]);

        try {
            $this->answered = $askMaterial->handle($this->material, Auth::user(), $this->question, Locale::current());
        } catch (AiUnavailable $e) {
            report($e);
            $this->addError('question', __('Your material could not be searched right now. Please try again in a minute.'));
        }
    }

    public function render(): View
    {
        return view('livewire.materials.ask', [
            'passages' => $this->material->passagesBehind($this->answered->quotes ?? []),
        ]);
    }
}
