<?php

use App\Http\Controllers\Api\PruneReadingsController;
use App\Http\Middleware\McpToken;
use Illuminate\Support\Facades\Route;

// Authenticated with the same secret as MCP: "Authorization: Bearer <MCP_TOKEN>".
Route::middleware([McpToken::class, 'throttle:10,1'])->group(function () {
    Route::post('readings/prune', PruneReadingsController::class)->name('api.readings.prune');
});
