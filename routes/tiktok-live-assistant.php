<?php

use Illuminate\\Support\\Facades\\Route;

Route::middleware('auth')->group(function (): void {
    Route::view('/tools/tiktok-live-assistant', 'tools.tiktok-live-assistant')
        ->name('tiktok-live-assistant.index');
});
