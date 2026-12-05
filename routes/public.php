<?php

use Illuminate\Support\Facades\Route;
use PluginPlatform\Shelf\Controllers\ShelfImageController;

Route::prefix('v1')->group(function () {
    Route::prefix('shelf')->group(function () {
        // Uploaded and cached images: a temporary signed URL, so an <img> tag can show it without the API token.
        Route::get('previewShelfImage', [ShelfImageController::class, 'previewShelfImage'])
            ->name('previewShelfImage')
            ->middleware(['signed']);
    });
});
