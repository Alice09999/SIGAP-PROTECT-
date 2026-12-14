<?php
/**
 * config/api.php — Helper umum untuk seluruh REST API SIGAP PROTECT
 * PHP Native, tanpa framework.
 */

declare(strict_types=1);

/** Metode HTTP request saat ini (uppercase). */
function api_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/** Waktu sekarang dalam format konsisten aplikasi: Y-m-d H:i */
function api_now(): string
{
    return date('Y-m-d H:i');
}

/**
 * Membaca body request JSON (fallback: query string / $_POST).
 */
function api_input(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $json = [];
    $raw  = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $json = $decoded;
        }
    }

    // Gabungkan URL query ($_GET), body JSON, dan $_POST.
    // Body JSON dan POST memiliki prioritas lebih tinggi jika ada key ganda,
    // namun parameter query (seperti ?action=create) tetap dipertahankan.
    $cache = array_merge($_GET ?? [], $json, $_POST ?? []);
    return $cache;
}

/** Ambil nilai dari body/query, dengan default. */
function api_in(string $key, $default = null)
{
    $input = api_input();
    return array_key_exists($key, $input) ? $input[$key] : $default;
}

/** Kirim respons JSON lalu berhenti. */
function api_out($data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Respons sukses standar. */
function api_ok($data = null, string $message = ''): void
{
    api_out(['success' => true, 'message' => $message, 'data' => $data]);
}

/** Respons gagal standar. */
function api_fail(string $message, int $httpCode = 400): void
{
    api_out(['success' => false, 'error' => $message], $httpCode);
}

/** Metode tidak didukung. */
function api_method_not_allowed(array $allowed): void
{
    header('Allow: ' . implode(', ', $allowed));
    api_fail('Metode ' . api_method() . ' tidak didukung. Gunakan: ' . implode(', ', $allowed), 405);
}

/**
 * Insert baris baru. Bila $kodeCol kosong, kode di-generate dari prefix
 * (contoh: INC-001, LOG-001) sehingga tidak pernah duplikat.
 *
 * @return string nilai kode yang tersimpan
 */
function db_insert(PDO $pdo, string $table, array $data, string $prefix = '', string $kodeCol = ''): string
{
    if ($prefix !== '' && $kodeCol !== '' && ($data[$kodeCol] ?? '') === '') {
        $data[$kodeCol] = db_next_kode($pdo, $table, $kodeCol, $prefix);
    }

    $cols = array_keys($data);
    $sql  = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $cols) . '`) VALUES ('
          . implode(',', array_fill(0, count($cols), '?')) . ')';

    try {
        $pdo->prepare($sql)->execute(array_values($data));
    } catch (PDOException $e) {
        // Kode duplikat -> generate ulang satu kali lalu coba lagi
        if ((string) $e->getCode() === '23000' && $prefix !== '' && $kodeCol !== '') {
            $data[$kodeCol] = db_next_kode($pdo, $table, $kodeCol, $prefix);
            $pdo->prepare($sql)->execute(array_values($data));
        } else {
            throw $e;
        }
    }

    return (string) ($data[$kodeCol] ?? '');
}

/**
 * Kode berikutnya berdasar angka terbesar pada kolom kode.
 */
function db_next_kode(PDO $pdo, string $table, string $kolom, string $prefix): string
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(`{$kolom}`, LENGTH(?) + 1) AS UNSIGNED)), 0)
         FROM `{$table}` WHERE `{$kolom}` LIKE ?"
    );
    $stmt->execute([$prefix, $prefix . '%']);
    $max = (int) $stmt->fetchColumn();
    return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
}

/**
 * Konversi string JSON kolom ke array (aman bila kosong/ rusak).
 */
function api_json_array(?string $json): array
{
    if ($json === null || $json === '') {
        return [];
    }
    $decoded = json_decode($json, true);
    return is_array($decoded) ? $decoded : [];
}

/** Normalisasi teks dari input menjadi string bersih.
 *  Nilai null atau string kosong akan diganti dengan $default. */
function api_str($value, string $default = ''): string
{
    if ($value === null || is_array($value)) {
        return $default;
    }
    $str = trim((string) $value);
    return $str === '' ? $default : $str;
}
