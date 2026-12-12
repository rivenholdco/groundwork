<?php

namespace App\Livewire\Materials;

use App\Models\Material;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My materials')]
class Index extends Component
{
    public function delete(Material $material): void
    {
        $this->authorize('delete', $material);

        $material->delete();

        Flux::toast(variant: 'success', text: __('Material deleted, with everything made from it.'));
    }

    public function render(): View
    {
        return view('livewire.materials.index', [
            'materials' => Auth::user()->materials()->latest()->get(),
        ]);
    }
}
