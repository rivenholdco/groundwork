<?php

use App\Http\Controllers\Auth\DemoSessionController;
use App\Http\Controllers\Auth\GuestSessionController;
use App\Livewire\Materials\Index as MaterialsIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['guest', 'throttle:start-session'])->group(function () {
    Route::post('guest', [GuestSessionController::class, 'store'])->name('guest.store');
    Route::post('demo', [DemoSessionController::class, 'store'])->name('demo.store');
});

Route::middleware('auth')->group(function () {
    Route::livewire('materials', MaterialsIndex::class)->name('materials.index');
});

require __DIR__.'/settings.php';
