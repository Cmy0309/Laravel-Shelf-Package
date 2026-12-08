<?php

use Illuminate\Support\Facades\Route;
use PluginPlatform\Shelf\Controllers\ShelfImageController;

Route::prefix('v1')->group(function () {
    Route::prefix('shelf')->group(function () {
        // Uploaded and cached images: a temporary signed URL, so an <img> tag can show it without the API token.
        Route::controller(ShelfImageController::class)->group(function () {
            Route::get('previewShelfImage', 'previewShelfImage')
                ->name('previewShelfImage')
                ->middleware(['signed', 'throttle:shelf-images']);
        });
    });
});
