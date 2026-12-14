<?php
/**
 * api/_bootstrap.php — bootstrap bersama untuk seluruh endpoint REST API
 * SIGAP PROTECT. PHP Native + PDO, tanpa framework.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../config/mqtt.php';

// Header JSON + CORS longgar untuk pengembangan lokal
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('X-Content-Type-Options: nosniff');

if (api_method() === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/** Tangani Exception PDO menjadi respons JSON yang rapi. */
function api_handle_exception(Throwable $e): void
{
    $code    = (string) $e->getCode();
    $message = $e->getMessage();

    if ($code === '23000') {
        if (stripos($message, 'FOREIGN KEY') !== false) {
            api_fail('Relasi data tidak valid: pekerja/gelang/insiden terkait tidak ditemukan.', 422);
        }
        api_fail('Data sudah ada (duplikat).', 409);
    }
    api_fail('Terjadi kesalahan server: ' . $message, 500);
}
