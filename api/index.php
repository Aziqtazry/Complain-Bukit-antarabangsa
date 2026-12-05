<?php

if (getenv('VERCEL') === '1') {
    if (! getenv('DB_URL') && parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== '/api/health') {
        http_response_code(503);
        header('Content-Type: application/json');
        header('Cache-Control: private, no-store');
        echo json_encode(['message' => 'Pangkalan data portal belum tersedia. Sila cuba lagi kemudian.']);

        return;
    }

    foreach (['config', 'events', 'packages', 'routes', 'services'] as $cache) {
        $key = 'APP_'.strtoupper($cache).'_CACHE';
        $_ENV[$key] = '/tmp/bukit-antarabangsa-'.$cache.'.php';
    }
    $_ENV['VIEW_COMPILED_PATH'] = '/tmp';

    // Keep /api in Laravel's route path when Vercel rewrites to this function.
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

require __DIR__.'/../public/index.php';
