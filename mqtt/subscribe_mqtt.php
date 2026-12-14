<?php
/**
 * mqtt/subscribe_mqtt.php — Subscriber MQTT (jalur alternatif gelang ESP32 -> server).
 *
 * Jalankan sebagai proses panjang (CLI / Windows Service):
 *   php mqtt/subscribe_mqtt.php
 *
 * Opsional:
 *   php mqtt/subscribe_mqtt.php --host=127.0.0.1 --port=1883 ^
 *        --topic="sigap/band/#" ^
 *        --api="http://127.0.0.1/sigap-protect/api/ingest_telemetri.php"
 *
 * Alur:
 *   1. Berlangganan topik sigap/band/<device_id>/<event>
 *   2. Setiap pesan diterjemahkan menjadi JSON
 *      { device_id, event, accel, g_force, battery, ts }
 *   3. Diteruskan ke REST API ingest_telemetri.php (jalur HTTP utama)
 *      sehingga data masuk ke tabel `telemetri` + membuat insiden bila event
 *      darurat (fall / sos).
 *
 * Topik yang didukung:
 *   sigap/band/<device_id>/fall        -> Dugaan Jatuh
 *   sigap/band/<device_id>/sos         -> SOS
 *   sigap/band/<device_id>/heartbeat   -> status & baterai
 *   sigap/band/<device_id>/vibration   -> getaran balasan / pengukuran
 *   sigap/band/<device_id>/button      -> tombol fisik ditekan
 *
 * Catatan: skrip ini TIDAK mengubah firmware ESP32. Ia hanya meneruskan
 * payload yang sudah dikirim perangkat ke API yang sama dengan jalur HTTP.
 */

declare(strict_types=1);

require_once __DIR__ . '/mqtt_client.php';
require_once __DIR__ . '/../config/mqtt.php';

// --------------------------------------------------------------
// Argumen CLI
// --------------------------------------------------------------
$opts = [
    'host'   => SIGAP_MQTT_HOST,
    'port'   => SIGAP_MQTT_PORT,
    'topic'  => SIGAP_MQTT_TOPIC_PREFIX . '#',
    'api'    => 'http://127.0.0.1/sigap-protect/api/ingest_telemetri.php',
    'verbose'=> true,
];

foreach (array_slice($argv ?? [], 1) as $arg) {
    if (!str_contains($arg, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $arg, 2);
    $key = ltrim((string) $key, '-');
    if (array_key_exists($key, $opts)) {
        $opts[$key] = ($key === 'port') ? (int) $value : $value;
    }
}

$EVENT_DIKENAL = ['fall', 'sos', 'heartbeat', 'vibration', 'button'];

function log_cli(string $pesan, bool $aktif = true): void
{
    if (!$aktif) {
        return;
    }
    echo '[' . date('Y-m-d H:i:s') . '] ' . $pesan . PHP_EOL;
}

/**
 * Kirim payload ke REST API ingest (jalur HTTP).
 * @return array{ok:bool, detail:string}
 */
function kirim_ke_api(string $url, array $data, float $timeout = 6.0): array
{
    $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ctx  = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n" .
                               "Content-Length: " . strlen($body) . "\r\n" .
                               "Connection: close\r\n",
            'content'       => $body,
            'timeout'       => $timeout,
            'ignore_errors' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        return ['ok' => false, 'detail' => 'Tidak dapat menghubungi API ' . $url];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'detail' => 'Respons API bukan JSON: ' . substr($raw, 0, 200)];
    }
    if (($decoded['success'] ?? false) !== true) {
        return ['ok' => false, 'detail' => (string) ($decoded['error'] ?? 'API melaporkan kegagalan')];
    }
    return ['ok' => true, 'detail' => (string) ($decoded['message'] ?? 'OK')];
}

/**
 * Terjemahkan topik + payload MQTT menjadi data ingest.
 * @return array|null null bila topik/payload tidak dikenal
 */
function terjemah_pesan(string $topic, string $payload): ?array
{
    global $EVENT_DIKENAL;

    $parts = array_values(array_filter(explode('/', trim($topic, '/')), 'strlen'));
    // pola: sigap/band/<device>/<event>
    $device = $parts[2] ?? '';
    $event  = strtolower($parts[3] ?? '');

    $json = [];
    if ($payload !== '') {
        $decoded = json_decode($payload, true);
        if (is_array($decoded)) {
            $json = $decoded;
        }
    }

    if (!in_array($event, $EVENT_DIKENAL, true)) {
        $event = strtolower((string) ($json['event'] ?? ''));
    }
    if (!in_array($event, $EVENT_DIKENAL, true)) {
        // topik data/telemetry tanpa event eksplisit -> heartbeat
        $event = 'heartbeat';
    }
    if ($device === '' && isset($json['device_id'])) {
        $device = (string) $json['device_id'];
    }
    if ($device === '') {
        return null;
    }

    // Field dari payload dulu, lalu topik yang menang (lebih otoritatif)
    $data = $json;
    $data['device_id'] = $device;
    $data['event']     = $event;
    if (isset($json['ts'])) {
        $data['ts'] = (string) $json['ts'];
    } else {
        $data['ts'] = date('Y-m-d H:i:s');
    }

    return $data;
}

/**
 * Proses isi paket PUBLISH: ekstrak topik + payload, kirim ke REST API.
 */
function proses_body_publish(string $body, array $opts): void
{
    $topicLen = strlen($body) >= 2 ? (ord($body[0]) << 8) | ord($body[1]) : 0;
    if ($topicLen === 0 || strlen($body) < 2 + $topicLen) {
        log_cli('Paket PUBLISH rusak diabaikan.');
        return;
    }

    $topic   = substr($body, 2, $topicLen);
    $payload = substr($body, 2 + $topicLen);

    $data = terjemah_pesan($topic, $payload);
    if ($data === null) {
        log_cli('Topik tidak dikenal diabaikan: ' . $topic, !empty($opts['verbose']));
        return;
    }

    $hasil  = kirim_ke_api((string) $opts['api'], $data);
    $status = $hasil['ok'] ? 'OK' : 'GAGAL';
    log_cli(sprintf(
        '[%s] %s %s -> %s | %s',
        $status,
        $data['device_id'],
        $data['event'],
        $topic,
        $hasil['detail']
    ));
}

// --------------------------------------------------------------
// Loop utama
// --------------------------------------------------------------
log_cli('Subscriber SIGAP PROTECT dimulai.');
log_cli('Broker   : ' . $opts['host'] . ':' . $opts['port']);
log_cli('Topik    : ' . $opts['topic']);
log_cli('API tujuan: ' . $opts['api']);
log_cli('Tekan Ctrl+C untuk berhenti.');
echo str_repeat('-', 72), PHP_EOL;

$percobaanUlang = 0;

while (true) {
    $client = new SigapMqttClient(
        (string) $opts['host'],
        (int) $opts['port'],
        'sigap-sub-' . getmypid(),
        60
    );

    try {
        $client->connect(5.0);
        $client->subscribe([(string) $opts['topic']], 1);
        $percobaanUlang = 0;
        log_cli('Terhubung & berlangganan. Menunggu pesan...');
    } catch (Throwable $e) {
        log_cli('GAGAL: ' . $e->getMessage());
        $percobaanUlang++;
        sleep(min(30, 2 ** min($percobaanUlang, 5)));
        continue;
    }

    $pingTerakhir = microtime(true);

    try {
        while (true) {
            foreach ($client->drainPending() as $body) {
                proses_body_publish($body, $opts);
            }

            $packet = $client->readPacket(1.0);
            if ($packet === null) {
                if (microtime(true) - $pingTerakhir > ($client->keepAliveInterval() * 0.5)) {
                    $client->ping();
                    $pingTerakhir = microtime(true);
                }
                continue;
            }

            [$type, $body] = $packet;

            if ($type === 3) { // PUBLISH
                proses_body_publish($body, $opts);
            } elseif ($type === 13) { // PINGRESP
                $pingTerakhir = microtime(true);
            }
        }
    } catch (Throwable $e) {
        log_cli('Koneksi terputus: ' . $e->getMessage());
        $client->disconnect();
        $percobaanUlang++;
        sleep(min(30, 2 ** min($percobaanUlang, 5)));
    }
}
