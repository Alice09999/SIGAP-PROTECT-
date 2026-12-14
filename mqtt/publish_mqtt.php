<?php
/**
 * mqtt/publish_mqtt.php — CLI publish pesan MQTT (dipakai web app / pengawas K3).
 *
 * Pemakaian:
 *   php mqtt/publish_mqtt.php <topic> <payload-json> [host] [port]
 *
 * Contoh:
 *   php mqtt/publish_mqtt.php "sigap/band/PROTECT-001/vibrate" "{\"gelang\":\"PROTECT-001\",\"pola\":\"5s/5s\"}"
 *
 * Selalu mencetak JSON ke stdout:
 *   {"success":true,  "mode":"mqtt",   "message":"..."}
 *   {"success":false, "mode":"gagal",  "message":"..."}
 */

declare(strict_types=1);

require_once __DIR__ . '/mqtt_client.php';
require_once __DIR__ . '/../config/mqtt.php';

$topic   = isset($argv[1]) ? trim((string) $argv[1]) : '';
$payload = isset($argv[2]) ? (string) $argv[2] : '';
$host    = isset($argv[3]) && $argv[3] !== '' ? (string) $argv[3] : SIGAP_MQTT_HOST;
$port    = isset($argv[4]) && $argv[4] !== '' ? (int) $argv[4] : SIGAP_MQTT_PORT;

function keluar(bool $sukses, string $mode, string $pesan): void
{
    echo json_encode(
        ['success' => $sukses, 'mode' => $mode, 'message' => $pesan],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ), PHP_EOL;
    exit(0);
}

if ($topic === '') {
    keluar(false, 'gagal', 'Topic wajib diisi. Pemakaian: php mqtt/publish_mqtt.php <topic> <payload>');
}

// 1. Jalur utama: klien MQTT murni PHP
try {
    $client = new SigapMqttClient($host, $port, SIGAP_MQTT_CLIENT_ID, 30);
    $client->connect(3.0);
    $client->publish($topic, $payload, 0, false);
    $client->disconnect();
    keluar(true, 'mqtt', 'Pesan diterbitkan ke topik ' . $topic . ' (' . strlen($payload) . ' byte).');
} catch (Throwable $e) {
    $galatKlien = $e->getMessage();
}

// 2. Cadangan: mosquitto_pub bila tersedia
$pub = trim((string) @shell_exec('where mosquitto_pub 2>nul'));
if ($pub !== '') {
    $cmd = sprintf(
        'mosquitto_pub -h %s -p %d -t %s -m %s 2>&1',
        escapeshellarg($host),
        $port,
        escapeshellarg($topic),
        escapeshellarg($payload)
    );
    $out = (string) @shell_exec($cmd);
    if (trim($out) === '') {
        keluar(true, 'mqtt', 'Pesan diterbitkan via mosquitto_pub ke topik ' . $topic . '.');
    }
    keluar(false, 'gagal', 'mosquitto_pub gagal: ' . trim($out));
}

keluar(false, 'gagal', 'Tidak dapat menerbitkan pesan. ' . $galatKlien);
