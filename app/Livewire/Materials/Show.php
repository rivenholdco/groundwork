<?php

namespace App\Livewire\Materials;

use App\Models\Material;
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

    public function delete(): void
    {
        $this->authorize('delete', $this->material);

        $this->material->delete();

        $this->redirectRoute('materials.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.materials.show', [
            'chunks' => $this->material->chunks()->get(['id', 'material_id', 'position', 'page', 'content']),
        ])->title($this->material->title);
    }
}
