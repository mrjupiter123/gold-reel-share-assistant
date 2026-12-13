<?php

use App\Http\Controllers\GroupController;
use App\Http\Controllers\ReelController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/', [ReelController::class, 'create'])->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::resource('groups', GroupController::class)->only(['index', 'store', 'edit', 'update']);
    Route::get('/history', [ReelController::class, 'index'])->name('reels.index');
    Route::post('/reels', [ReelController::class, 'store'])->name('reels.store');
    Route::get('/reels/{reel}', [ReelController::class, 'show'])->name('reels.show');
    Route::patch('/reels/{reel}/shares/{share}', [ReelController::class, 'updateShare'])
        ->scopeBindings()->name('shares.update');
});
