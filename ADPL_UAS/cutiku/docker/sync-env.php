<?php

// Menyelaraskan environment container ke .env agar php artisan serve memakai konfigurasi yang sama.
$file = '.env';
$keys = [
    'APP_ENV', 'APP_DEBUG', 'APP_URL', 'APP_TIMEZONE', 'JAM_BATAS_MASUK', 'SALDO_MENIPIS',
    'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
    'SESSION_DRIVER', 'SESSION_LIFETIME', 'SESSION_SECURE_COOKIE',
    'CACHE_STORE', 'QUEUE_CONNECTION', 'SEED_PASSWORD',
];

$lines = is_file($file) ? (file($file, FILE_IGNORE_NEW_LINES) ?: []) : [];
foreach ($keys as $key) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        continue;
    }
    $found = false;
    foreach ($lines as $i => $line) {
        if (str_starts_with($line, $key.'=')) {
            $lines[$i] = $key.'='.$value;
            $found = true;
            break;
        }
    }
    if (! $found) {
        $lines[] = $key.'='.$value;
    }
}
file_put_contents($file, implode("\n", $lines)."\n");
