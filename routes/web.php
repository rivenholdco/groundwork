<?php

use App\Http\Controllers\Auth\DemoSessionController;
use App\Http\Controllers\Auth\GuestSessionController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Materials\Create as CreateMaterial;
use App\Livewire\Materials\Index as MaterialsIndex;
use App\Livewire\Materials\Practice as PracticeMaterial;
use App\Livewire\Materials\Show as ShowMaterial;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['guest', 'throttle:start-session'])->group(function () {
    Route::post('guest', [GuestSessionController::class, 'store'])->name('guest.store');
    Route::post('demo', [DemoSessionController::class, 'store'])->name('demo.store');
});

Route::middleware('auth')->group(function () {
    Route::livewire('materials', MaterialsIndex::class)->name('materials.index');
    Route::livewire('materials/new', CreateMaterial::class)->name('materials.create');
    Route::livewire('materials/{material}', ShowMaterial::class)->name('materials.show')->whereUuid('material');
    Route::livewire('materials/{material}/practice/{topic?}', PracticeMaterial::class)->name('materials.practice')->whereUuid(['material', 'topic']);
});

require __DIR__.'/settings.php';

// Unknown addresses go through the web middleware too, so the 404 page speaks the visitor's language.
Route::fallback(fn () => abort(404));
