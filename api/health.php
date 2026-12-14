<?php
/**
 * api/health.php — Status integrasi sistem (ditampilkan di halaman Pengaturan)
 *
 * GET -> { database, mqtt, cctvAI, gelangESP32, ringkasan }
 *
 * Status dihitung dari kondisi nyata:
 *   - database  : koneksi PDO aktif
 *   - mqtt      : broker dapat dihubungi (fsockopen 127.0.0.1:1883)
 *   - cctvAI    : ada / tidaknya baris di tabel deteksi_cctv
 *   - gelang    : ada / tidaknya baris di tabel telemetri
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    $pdo = sigap_db();

    $one = function (string $sql) use ($pdo) {
        return (int) $pdo->query($sql)->fetchColumn();
    };

    // Database
    $db = [
        'status' => 'Terhubung',
        'detail' => SIGAP_DB_NAME . ' @ ' . SIGAP_DB_HOST . ':' . SIGAP_DB_PORT,
    ];

    // MQTT
    if (mqtt_broker_available()) {
        $mqtt = [
            'status' => 'Terhubung',
            'detail' => 'Broker MQTT ' . SIGAP_MQTT_HOST . ':' . SIGAP_MQTT_PORT . ' aktif',
        ];
    } else {
        $mqtt = [
            'status' => 'Belum Terhubung',
            'detail' => 'Broker MQTT ' . SIGAP_MQTT_HOST . ':' . SIGAP_MQTT_PORT
                . ' tidak aktif (jalur HTTP API tetap tersedia)',
        ];
    }

    // CCTV AI — berdasar data deteksi yang benar-benar diterima
    $deteksiTotal = $one('SELECT COUNT(*) FROM deteksi_cctv');
    $lastDeteksi  = $pdo->query('SELECT camera_id, diterima_pada FROM deteksi_cctv ORDER BY id DESC LIMIT 1')->fetch();
    $cctvAi = $deteksiTotal > 0
        ? [
            'status'  => 'Terhubung',
            'detail'  => $deteksiTotal . ' deteksi diterima • terakhir '
                . ($lastDeteksi['diterima_pada'] ?? '-') . ' (' . ($lastDeteksi['camera_id'] ?? '-') . ')',
            'total'   => $deteksiTotal,
            'terakhir'=> $lastDeteksi['diterima_pada'] ?? null,
        ]
        : [
            'status' => 'Belum Terhubung',
            'detail' => 'Belum ada hasil deteksi AI yang diterima',
            'total'  => 0,
            'terakhir' => null,
        ];

    // Gelang ESP32 — berdasar telemetri yang benar-benar diterima
    $telTotal   = $one('SELECT COUNT(*) FROM telemetri');
    $lastTel    = $pdo->query('SELECT device_id, diterima_pada FROM telemetri ORDER BY id DESC LIMIT 1')->fetch();
    $gelangEsp32 = $telTotal > 0
        ? [
            'status'  => 'Terhubung',
            'detail'  => $telTotal . ' paket telemetri diterima • terakhir '
                . ($lastTel['diterima_pada'] ?? '-') . ' (' . ($lastTel['device_id'] ?? '-') . ')',
            'total'   => $telTotal,
            'terakhir'=> $lastTel['diterima_pada'] ?? null,
        ]
        : [
            'status' => 'Belum Terhubung',
            'detail' => 'Belum ada telemetri dari gelang ESP32',
            'total'  => 0,
            'terakhir' => null,
        ];

    api_ok([
        'database'    => $db,
        'mqtt'        => $mqtt,
        'cctvAI'      => $cctvAi,
        'gelangESP32' => $gelangEsp32,
        'ringkasan'   => [
            'pekerja'       => $one('SELECT COUNT(*) FROM pekerja'),
            'gelang'        => $one('SELECT COUNT(*) FROM gelang'),
            'insiden'       => $one('SELECT COUNT(*) FROM insiden'),
            'riwayat'       => $one('SELECT COUNT(*) FROM riwayat'),
            'telemetri'     => $telTotal,
            'deteksiCctv'   => $deteksiTotal,
            'perintahGetar' => $one('SELECT COUNT(*) FROM perintah_getar'),
        ],
    ]);
} catch (Throwable $e) {
    api_handle_exception($e);
}
