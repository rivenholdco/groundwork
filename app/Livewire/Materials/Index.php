<?php

namespace App\Livewire\Materials;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My materials')]
class Index extends Component
{
    public function render(): View
    {
        return view('livewire.materials.index');
    }
}
