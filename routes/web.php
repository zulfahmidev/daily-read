<?php

use App\Http\Controllers\ReadingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/', [ReadingController::class, 'index'])->name('home');
    Route::get('readings/{reading}', [ReadingController::class, 'show'])->name('readings.show');
    Route::post('readings/{reading}/like', [ReadingController::class, 'toggleLike'])->name('readings.like');
});

require __DIR__.'/auth.php';
