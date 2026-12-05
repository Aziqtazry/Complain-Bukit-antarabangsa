<?php

if (getenv('VERCEL') === '1' && ! getenv('DB_URL')
    && parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== '/api/health') {
    http_response_code(503);
    header('Content-Type: application/json');
    header('Cache-Control: private, no-store');
    echo json_encode(['message' => 'Pangkalan data portal belum tersedia. Sila cuba lagi kemudian.']);

    return;
}

require __DIR__.'/../public/index.php';
