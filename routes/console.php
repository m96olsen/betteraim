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

// Röktest efter publicering: öppnar de viktigaste sidorna som testanvändaren och
// misslyckas om någon svarar med fel (körs av .github/workflows/deploy.yml).
Artisan::command('app:smoke', function () {
    $user = \App\Models\User::where('email', 'test')->first();
    if (! $user) { $this->warn('Testanvändaren saknas – hoppar över.'); return 0; }
    $session = $user->shootingSessions()->latest('started_at')->first();
    $urls = ['/', '/hem', '/analys', '/session/ny'];
    if ($session) {
        $urls[] = "/session/{$session->id}";
        $urls[] = "/session/{$session->id}/serie/1";
        $urls[] = "/session/{$session->id}/serie/2";
        $urls[] = "/session/{$session->id}/serie/2/bild";
    }
    $urls[] = '/grenar';
    $urls[] = '/grenar/ny';
    $urls[] = '/tavlingar';
    $urls[] = '/tavlingar/ny';
    $urls[] = '/anslut';
    $comp = \App\Models\Competition::where('organizer_id', $user->id)->latest()->first();
    if ($comp) {
        $urls[] = "/tavlingar/{$comp->id}";
    }
    $logFile = storage_path('logs/laravel.log');
    $logSize = is_file($logFile) ? filesize($logFile) : 0;
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
    $failed = 0;
    foreach ($urls as $url) {
        \Illuminate\Support\Facades\Auth::guard('web')->setUser($user);
        $res = $kernel->handle(\Illuminate\Http\Request::create($url, 'GET'));
        $code = $res->getStatusCode();
        $ok = $code < 400 || ($url === '/' && $code === 302);
        $this->line(sprintf('%s %d %s', $ok ? 'OK ' : 'FEL', $code, $url));
        if (! $ok) $failed++;
    }
    if ($failed && is_file($logFile)) {
        $this->error('Senaste fel i loggen:');
        $this->line(substr(file_get_contents($logFile, false, null, $logSize), 0, 3000));
    }
    return $failed ? 1 : 0;
})->purpose('Röktest av de viktigaste sidorna');
