<?php

// Slår ihop nycklar från .env.update in i .env (ersätter eller lägger till) och raderar .env.update.
// Körs av publiceringsflödet på servern. Användning: php deploy/merge-env.php

$dir = dirname(__DIR__);
$envFile = "$dir/.env";
$updateFile = "$dir/.env.update";

if (! is_file($updateFile)) {
    exit(0);
}

$env = is_file($envFile) ? file($envFile, FILE_IGNORE_NEW_LINES) : [];
$updates = [];
foreach (file($updateFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (preg_match('/^([A-Z0-9_]+)=(.*)$/', $line, $m)) {
        $updates[$m[1]] = $line;
    }
}

foreach ($env as $i => $line) {
    if (preg_match('/^([A-Z0-9_]+)=/', $line, $m) && isset($updates[$m[1]])) {
        $env[$i] = $updates[$m[1]];
        unset($updates[$m[1]]);
    }
}
foreach ($updates as $line) {
    $env[] = $line;
}

file_put_contents($envFile, implode("\n", $env)."\n");
chmod($envFile, 0600);
unlink($updateFile);
echo 'Uppdaterade .env med '.count(file($envFile))." rader.\n";
