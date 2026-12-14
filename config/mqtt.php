<?php
/**
 * config/mqtt.php — Konfigurasi broker MQTT SIGAP PROTECT
 *
 * Broker opsional (Mosquitto). Bila tidak berjalan, seluruh fitur tetap
 * bekerja melalui HTTP API; hanya pengiriman perintah getar yang menunggu.
 */

declare(strict_types=1);

const SIGAP_MQTT_HOST       = '127.0.0.1';
const SIGAP_MQTT_PORT       = 1883;
const SIGAP_MQTT_CLIENT_ID  = 'sigap-protect-php';

// Topik yang dipakai gelang ESP32-C3
//   sigap/band/<device_id>/fall       -> dugaan jatuh
//   sigap/band/<device_id>/sos        -> tombol darurat
//   sigap/band/<device_id>/heartbeat  -> status & baterai
//   sigap/band/<device_id>/vibrate    -> perintah getar (server -> gelang)
const SIGAP_MQTT_TOPIC_PREFIX = 'sigap/band/';

/** Cek apakah broker MQTT dapat dihubungi (timeout pendek). */
function mqtt_broker_available(): bool
{
    $errno = 0;
    $errstr = '';
    $fp = @fsockopen(SIGAP_MQTT_HOST, SIGAP_MQTT_PORT, $errno, $errstr, 0.4);
    if (is_resource($fp)) {
        fclose($fp);
        return true;
    }
    return false;
}

/**
 * Kirim perintah getar ke gelang melalui broker MQTT (bila tersedia).
 * Menggunakan `mosquitto_pub` bila ada di PATH, atau skrip mqtt/publish_mqtt.php.
 *
 * @return array{mode:string, detail:string}
 */
function mqtt_publish_vibrate(string $gelangId, string $pola): array
{
    if (!mqtt_broker_available()) {
        return [
            'mode'   => 'antre',
            'detail' => 'Broker MQTT ' . SIGAP_MQTT_HOST . ':' . SIGAP_MQTT_PORT
                . ' tidak aktif. Perintah disimpan pada tabel perintah_getar dan akan dikirim saat broker aktif.',
        ];
    }

    $topic   = SIGAP_MQTT_TOPIC_PREFIX . $gelangId . '/vibrate';
    $payload = json_encode([
        'gelang' => $gelangId,
        'pola'   => $pola,
        'aktif'  => 5,
        'jeda'   => 5,
    ], JSON_UNESCAPED_UNICODE);

    $pub = trim((string) @shell_exec('where mosquitto_pub 2>nul'));
    if ($pub !== '') {
        $cmd = sprintf(
            'mosquitto_pub -h %s -p %d -t %s -m %s',
            escapeshellarg(SIGAP_MQTT_HOST),
            SIGAP_MQTT_PORT,
            escapeshellarg($topic),
            escapeshellarg($payload)
        );
        @shell_exec($cmd);
        return ['mode' => 'mqtt', 'detail' => 'Perintah dikirim ke topik ' . $topic];
    }

    // Fallback: lewat skrip PHP CLI (klien MQTT murni PHP, tanpa dependensi)
    $script = __DIR__ . '/../mqtt/publish_mqtt.php';
    if (is_file($script)) {
        $phpBinary = defined('PHP_BINARY') && PHP_BINARY !== '' ? PHP_BINARY : 'php';
        $cmd = sprintf(
            '%s %s %s %s',
            escapeshellarg($phpBinary),
            escapeshellarg($script),
            escapeshellarg($topic),
            escapeshellarg($payload)
        );
        $out = @shell_exec($cmd);
        if (is_string($out) && trim($out) !== '') {
            $decoded = json_decode(trim($out), true);
            if (is_array($decoded) && ($decoded['success'] ?? false)) {
                return ['mode' => 'mqtt', 'detail' => $decoded['message'] ?? 'Perintah dikirim via MQTT.'];
            }
        }
    }

    return [
        'mode'   => 'antre',
        'detail' => 'mosquitto_pub tidak ditemukan. Perintah disimpan pada tabel perintah_getar.',
    ];
}
