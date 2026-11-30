<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Radera utgångna tavelfoton (docs/beslut.md #2). Kräver att schemaläggaren körs via cron.
Artisan::command('images:prune', function () {
    $n = 0;
    \App\Models\SeriesImage::where('expires_at', '<=', now())
        ->where('share_for_training', false)
        ->each(function ($img) use (&$n) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($img->storage_path);
            $img->delete();
            $n++;
        });
    $this->info("Raderade $n utgångna foton.");
})->purpose('Radera tavelfoton äldre än 30 dagar');

\Illuminate\Support\Facades\Schedule::command('images:prune')->daily();
