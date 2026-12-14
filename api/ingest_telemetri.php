<?php
/**
 * api/ingest_telemetri.php — Penerima data ASLI dari gelang ESP32-C3
 *
 * POST JSON (jalur HTTP utama):
 * {
 *   "device_id" : "PROTECT-001",          // wajib
 *   "event"     : "fall|sos|heartbeat",   // wajib
 *   "accel"     : {"x":0.1,"y":0.2,"z":3.4}, // opsional
 *   "g_force"   : 3.45,                   // opsional
 *   "battery"   : 72,                     // opsional
 *   "ts"        : "2026-11-23 10:15:00"   // opsional (default: waktu server)
 * }
 *
 * Jalur alternatif (MQTT): jalankan `php mqtt/subscribe_mqtt.php`
 * yang meneruskan payload dari topik sigap/band/<device>/<event>
 * ke endpoint ini.
 *
 * Dampak:
 *   - selalu menyimpan baris ke tabel `telemetri`
 *   - event "fall"     -> membuat insiden "Dugaan Jatuh"  (sumber_data = esp32)
 *   - event "sos"      -> membuat insiden "SOS"           (sumber_data = esp32)
 *   - event "heartbeat"=> memperbarui status & baterai gelang
 *   - selalu menulis log riwayat & notifikasi terkait
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    if (api_method() !== 'POST') {
        api_method_not_allowed(['POST']);
    }

    $pdo = sigap_db();

    $deviceId = api_str(api_in('device_id', api_in('gelangId', '')), '');
    $event    = strtolower(api_str(api_in('event', ''), ''));
    $gForce   = api_in('g_force', null);
    $battery  = api_in('battery', null);
    $ts       = api_str(api_in('ts', ''), api_now());
    $accel    = is_array(api_in('accel', null)) ? api_in('accel') : [];

    if ($deviceId === '') {
        api_fail('device_id wajib diisi.');
    }
    if (!in_array($event, ['fall', 'sos', 'heartbeat', 'vibration', 'button'], true)) {
        api_fail('event tidak dikenal. Gunakan: fall, sos, heartbeat, vibration, button.');
    }

    // G-force dihitung dari accel bila tidak dikirim eksplisit
    if ($gForce === null && $accel) {
        $x = (float) ($accel['x'] ?? 0);
        $y = (float) ($accel['y'] ?? 0);
        $z = (float) ($accel['z'] ?? 0);
        $gForce = sqrt($x * $x + $y * $y + $z * $z) / 9.81;
    }

    $now = api_now();

    // 1. Simpan telemetri (data nyata — tidak pernah ikut di-reset)
    $stmt = $pdo->prepare(
        'INSERT INTO telemetri
            (device_id, gelang_id, topic, event_type, akselerasi_x, akselerasi_y, akselerasi_z,
             g_force, battery, payload, diterima_pada)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $deviceId,
        $deviceId,
        'sigap/band/' . $deviceId . '/' . $event,
        $event,
        isset($accel['x']) ? (float) $accel['x'] : null,
        isset($accel['y']) ? (float) $accel['y'] : null,
        isset($accel['z']) ? (float) $accel['z'] : null,
        $gForce !== null ? (float) $gForce : null,
        $battery !== null ? (int) $battery : null,
        json_encode(api_input(), JSON_UNESCAPED_UNICODE),
        $now,
    ]);
    $telemetriId = (int) $pdo->lastInsertId();

    // 2. Cari gelang & pekerja terkait
    $gStmt = $pdo->prepare('SELECT * FROM gelang WHERE id = ?');
    $gStmt->execute([$deviceId]);
    $gelang = $gStmt->fetch();

    $pekerjaId  = $gelang['pekerja_id'] ?? null;
    $pekerjaNama = '';
    if ($pekerjaId) {
        $pStmt = $pdo->prepare('SELECT nama FROM pekerja WHERE id = ?');
        $pStmt->execute([$pekerjaId]);
        $p = $pStmt->fetch();
        $pekerjaNama = $p['nama'] ?? '';
    }

    $result = ['telemetriId' => $telemetriId, 'event' => $event, 'insiden' => null];

    // 3. Perbarui gelang (heartbeat / baterai)
    if ($gelang) {
        $pdo->prepare(
            'UPDATE gelang SET last_heartbeat = ?, aktivitas_terakhir = ?,
                    battery = COALESCE(?, battery), status = ? WHERE id = ?'
        )->execute([$now, $now, $battery !== null ? (int) $battery : null, 'Aktif', $deviceId]);
    }

    // 4. Buat insiden untuk event darurat (cegah duplikat dalam 60 detik)
    if (in_array($event, ['fall', 'sos'], true)) {
        $jenis = $event === 'fall' ? 'Dugaan Jatuh' : 'SOS';
        $dup   = $pdo->prepare(
            'SELECT id FROM insiden
             WHERE jenis = ? AND sumber = ? AND sumber_data = "esp32"
               AND created_at >= (NOW() - INTERVAL 60 SECOND)
             LIMIT 1'
        );
        $dup->execute([$jenis, $deviceId]);
        $existing = $dup->fetch();

        if ($existing) {
            $result['insiden'] = ['id' => $existing['id'], 'duplikat' => true];
        } else {
            $ket = $event === 'fall'
                ? 'Sensor IMU gelang mendeteksi pola jatuh'
                    . ($gForce !== null ? ' (g-force terukur ' . round((float) $gForce, 2) . ' G)' : '') . '.'
                : 'Tombol SOS ditekan pada gelang.';

            $newId = db_insert($pdo, 'insiden', [
                'id'          => '',
                'waktu'       => $now,
                'pekerja_id'  => $pekerjaId,
                'jenis'       => $jenis,
                'prioritas'   => 'Kritis',
                'status'      => 'Baru',
                'sumber'      => $deviceId,
                'keterangan'  => $ket,
                'catatan'     => '',
                'apd_helm'    => 1,
                'apd_rompi'   => 1,
                'apd_sepatu'  => 1,
                'sumber_data' => 'esp32',
            ], 'INC-', 'id');

            db_insert($pdo, 'notifikasi', [
                'id'          => '',
                'waktu'       => $now,
                'judul'       => ($event === 'fall' ? 'Dugaan Jatuh' : 'SOS') . ' — ' . ($pekerjaNama ?: $deviceId),
                'pesan'       => $ket,
                'jenis'       => 'kritis',
                'dibaca'      => 0,
                'insiden_id'  => $newId,
                'sumber_data' => 'esp32',
            ], 'NOTIF-', 'id');

            db_insert($pdo, 'riwayat', [
                'id'          => '',
                'waktu'       => $now,
                'kategori'    => 'Insiden',
                'aktivitas'   => ($event === 'fall' ? 'Dugaan jatuh' : 'SOS') . ' terdeteksi dari gelang',
                'detail'      => $deviceId . ($pekerjaNama ? ' — ' . $pekerjaNama : '')
                    . ($gForce !== null ? ' • g-force ' . round((float) $gForce, 2) . ' G' : ''),
                'user'        => 'Sistem',
                'sumber_data' => 'esp32',
            ], 'LOG-', 'id');

            $result['insiden'] = ['id' => $newId, 'duplikat' => false];
        }
    } elseif ($event === 'heartbeat' && !$gelang) {
        // Perangkat belum terdaftar — catat agar terlihat di riwayat
        db_insert($pdo, 'riwayat', [
            'id'          => '',
            'waktu'       => $now,
            'kategori'    => 'Gelang',
            'aktivitas'   => 'Perangkat belum terdaftar mengirim heartbeat',
            'detail'      => 'device_id: ' . $deviceId . ' — daftarkan pada halaman Absensi & Gelang',
            'user'        => 'Sistem',
            'sumber_data' => 'esp32',
        ], 'LOG-', 'id');
    }

    // 5. Handshake Perintah Getar Personal (Dua Arah via HTTP)
    // Periksa antrean perintah getar 'pending' khusus untuk perangkat ini
    $vStmt = $pdo->prepare(
        'SELECT id, pola, keterangan FROM perintah_getar
         WHERE gelang_id = ? AND status = "pending"
         ORDER BY id ASC LIMIT 1'
    );
    $vStmt->execute([$deviceId]);
    $pendingVibrate = $vStmt->fetch();

    if ($pendingVibrate) {
        $result['vibrate'] = [
            'id'         => (int) $pendingVibrate['id'],
            'pola'       => $pendingVibrate['pola'],
            'keterangan' => $pendingVibrate['keterangan'] ?? '',
        ];
        // Tandai sebagai 'sent' setelah berhasil disertakan dalam respons
        $pdo->prepare('UPDATE perintah_getar SET status = "sent", dikirim_pada = ? WHERE id = ?')
            ->execute([$now, $pendingVibrate['id']]);
    } else {
        $result['vibrate'] = null;
    }

    api_ok($result, 'Telemetri diterima.');
} catch (Throwable $e) {
    api_handle_exception($e);
}
