<?php
/**
 * config/database.php — Koneksi database MySQL (PDO) untuk SIGAP PROTECT
 * PHP Native, tanpa framework.
 */

declare(strict_types=1);

// ============================================================
// KONFIGURASI (sesuaikan bila berbeda dengan XAMPP Anda)
// ============================================================
const SIGAP_DB_HOST = '127.0.0.1';
const SIGAP_DB_PORT = 3306;
const SIGAP_DB_NAME = 'db_sigap_protect';
const SIGAP_DB_USER = 'root';
const SIGAP_DB_PASS = '';

/**
 * Mengembalikan instance PDO (singleton).
 */
function sigap_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        SIGAP_DB_HOST,
        SIGAP_DB_PORT,
        SIGAP_DB_NAME
    );

    try {
        $pdo = new PDO($dsn, SIGAP_DB_USER, SIGAP_DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error'   => 'Koneksi database gagal: ' . $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    return $pdo;
}
