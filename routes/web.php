<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    // Module Management Routes
    Route::prefix('modules')->name('modules.')->group(function () {
        Route::get('/', [App\Http\Controllers\ModuleController::class, 'index'])->name('index');
        Route::post('/upload', [App\Http\Controllers\ModuleController::class, 'upload'])->name('upload');
        Route::post('/{module}/enable', [App\Http\Controllers\ModuleController::class, 'enable'])->name('enable');
        Route::post('/{module}/disable', [App\Http\Controllers\ModuleController::class, 'disable'])->name('disable');
        Route::delete('/{module}', [App\Http\Controllers\ModuleController::class, 'destroy'])->name('destroy');
        Route::get('/menu-items', [App\Http\Controllers\ModuleController::class, 'getMenuItems'])->name('menu-items');
    });
});

require __DIR__.'/settings.php';
