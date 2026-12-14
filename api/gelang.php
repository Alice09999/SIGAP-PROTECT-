<?php
/**
 * api/gelang.php — Monitoring & Penugasan Gelang PROTECT (ESP32-C3)
 *
 * GET                                  -> daftar gelang
 * POST {action:"assign"}               -> presensi & penugasan gelang
 * POST {action:"unassign"}             -> lepas gelang (selesai shift)
 * POST {action:"create"}               -> daftarkan gelang baru
 * POST {action:"getar"}                -> kirim perintah getar ke gelang
 * POST {action:"offline"}              -> tandai gelang tidak aktif
 * PUT  {id, ...}                       -> ubah status/baterai/aktivitas
 */

require_once __DIR__ . '/_bootstrap.php';

const SIGAP_HEARTBEAT_TIMEOUT_SECONDS = 120; // 2 menit ambang batas timeout heartbeat ESP32

function gelang_hitung_status(array $r): string
{
    $statusDb = $r['status'] ?? 'Tidak Aktif';
    if ($statusDb !== 'Aktif') {
        return $statusDb;
    }

    // Jika perangkat memiliki riwayat heartbeat, evaluasi keaktifan real-time
    if (!empty($r['last_heartbeat'])) {
        $lastTime = strtotime((string) $r['last_heartbeat']);
        if ($lastTime !== false && (time() - $lastTime) > SIGAP_HEARTBEAT_TIMEOUT_SECONDS) {
            return 'Tidak Aktif';
        }
    }

    return 'Aktif';
}

function gelang_row_to_obj(array $r): array
{
    $statusTerkini = gelang_hitung_status($r);

    return [
        'id'                => $r['id'],
        'pekerja'           => $r['pekerja_id'],
        'status'            => $statusTerkini,
        'isOnline'          => ($statusTerkini === 'Aktif'),
        'jamKerja'          => $r['jam_kerja'],
        'battery'           => (int) $r['battery'],
        'aktivitasTerakhir' => $r['aktivitas_terakhir'],
        'lastHeartbeat'     => $r['last_heartbeat'],
    ];
}

try {
    $pdo    = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        // Sinkronkan status perangkat yang heartbeat-nya telah kedaluwarsa (> 2 menit)
        // Nilai historis last_heartbeat tetap utuh dan TIDAK diubah
        $pdo->exec(
            "UPDATE gelang 
             SET status = 'Tidak Aktif' 
             WHERE status = 'Aktif' 
               AND last_heartbeat IS NOT NULL 
               AND last_heartbeat < (NOW() - INTERVAL " . (int) SIGAP_HEARTBEAT_TIMEOUT_SECONDS . " SECOND)"
        );

        $stmt = $pdo->query('SELECT * FROM gelang ORDER BY id ASC');
        $data = [];
        foreach ($stmt->fetchAll() as $r) {
            $data[] = gelang_row_to_obj($r);
        }
        api_ok($data);
    }

    if ($method === 'POST') {
        $action = api_str(api_in('action', ''), 'assign');
        $now    = api_now();

        if ($action === 'assign') {
            $gelangId  = api_str(api_in('gelangId', ''));
            $pekerjaId = api_str(api_in('pekerjaId', ''));
            $status    = api_str(api_in('status', 'Aktif'), 'Aktif');
            $jamKerja  = api_str(api_in('jamKerja', ''), '08:00 - 17:00 WIB');

            if ($gelangId === '' || $pekerjaId === '') {
                api_fail('gelangId dan pekerjaId wajib diisi.');
            }

            $pStmt = $pdo->prepare('SELECT * FROM pekerja WHERE id = ?');
            $pStmt->execute([$pekerjaId]);
            $pekerja = $pStmt->fetch();
            if (!$pekerja) {
                api_fail('Pekerja tidak ditemukan.', 404);
            }

            // Gelang lama milik pekerja lain yang menempel pada gelang ini -> lepas
            $pdo->prepare('UPDATE pekerja SET gelang_id = NULL WHERE gelang_id = ? AND id <> ?')
                ->execute([$gelangId, $pekerjaId]);
            // Gelang lama pekerja ini -> kembalikan ke pos K3
            $pdo->prepare('UPDATE gelang SET pekerja_id = NULL, status = ? WHERE pekerja_id = ? AND id <> ?')
                ->execute(['Tidak Aktif', $pekerjaId, $gelangId]);

            // Daftarkan gelang bila belum ada
            $gStmt = $pdo->prepare('SELECT id FROM gelang WHERE id = ?');
            $gStmt->execute([$gelangId]);
            if (!$gStmt->fetch()) {
                $pdo->prepare(
                    'INSERT INTO gelang (id, pekerja_id, status, jam_kerja, battery, aktivitas_terakhir, sumber_data)
                     VALUES (?, ?, ?, ?, 95, ?, ?)'
                )->execute([$gelangId, $pekerjaId, $status, $jamKerja, $now, 'manual']);
            } else {
                $pdo->prepare(
                    'UPDATE gelang SET pekerja_id = ?, status = ?, jam_kerja = ?, aktivitas_terakhir = ? WHERE id = ?'
                )->execute([$pekerjaId, $status, $jamKerja, $now, $gelangId]);
            }

            $pdo->prepare('UPDATE pekerja SET gelang_id = ?, status = ?, jam_kerja = ? WHERE id = ?')
                ->execute([$gelangId, $status, $jamKerja, $pekerjaId]);

            // Log riwayat presensi
            db_insert($pdo, 'riwayat', [
                'id'          => '',
                'waktu'       => $now,
                'kategori'    => 'Gelang',
                'aktivitas'   => 'Presensi Masuk & Penugasan Gelang',
                'detail'      => $gelangId . ' diserahkan ke ' . $pekerja['nama'] . ' (' . $pekerja['divisi'] . ') • Jam Kerja: ' . $jamKerja,
                'user'        => 'Pengawas K3',
                'sumber_data' => 'manual',
            ], 'LOG-', 'id');

            $gStmt = $pdo->prepare('SELECT * FROM gelang WHERE id = ?');
            $gStmt->execute([$gelangId]);
            $pStmt->execute([$pekerjaId]);
            api_ok([
                'gelang'  => gelang_row_to_obj($gStmt->fetch()),
                'pekerja' => $pStmt->fetch(),
            ], 'Presensi & penugasan gelang tersimpan.');
        }

        if ($action === 'unassign') {
            $gelangId = api_str(api_in('gelangId', ''));
            if ($gelangId === '') {
                api_fail('gelangId wajib diisi.');
            }
            $gStmt = $pdo->prepare('SELECT * FROM gelang WHERE id = ?');
            $gStmt->execute([$gelangId]);
            $g = $gStmt->fetch();
            if (!$g) {
                api_fail('Gelang tidak ditemukan.', 404);
            }

            $nama = 'Pekerja';
            if ($g['pekerja_id']) {
                $pStmt = $pdo->prepare('SELECT nama, divisi FROM pekerja WHERE id = ?');
                $pStmt->execute([$g['pekerja_id']]);
                $p = $pStmt->fetch();
                if ($p) {
                    $nama = $p['nama'];
                }
            }

            $pdo->prepare('UPDATE gelang SET pekerja_id = NULL, status = ?, aktivitas_terakhir = ? WHERE id = ?')
                ->execute(['Tidak Aktif', $now, $gelangId]);
            if ($g['pekerja_id']) {
                $pdo->prepare('UPDATE pekerja SET gelang_id = NULL, status = ? WHERE id = ?')
                    ->execute(['Tidak Aktif', $g['pekerja_id']]);
            }

            db_insert($pdo, 'riwayat', [
                'id'          => '',
                'waktu'       => $now,
                'kategori'    => 'Gelang',
                'aktivitas'   => 'Pengembalian Gelang (Selesai Shift)',
                'detail'      => $gelangId . ' dikembalikan oleh ' . $nama . ' ke Pos K3',
                'user'        => 'Pengawas K3',
                'sumber_data' => 'manual',
            ], 'LOG-', 'id');

            $gStmt->execute([$gelangId]);
            api_ok(gelang_row_to_obj($gStmt->fetch()), 'Gelang dikembalikan ke Pos K3.');
        }

        if ($action === 'create') {
            $gelangId = api_str(api_in('id', api_in('gelangId', '')));
            if ($gelangId === '') {
                api_fail('id gelang wajib diisi.');
            }
            $gStmt = $pdo->prepare('SELECT id FROM gelang WHERE id = ?');
            $gStmt->execute([$gelangId]);
            if ($gStmt->fetch()) {
                api_fail('ID gelang sudah terdaftar.', 409);
            }
            $pdo->prepare(
                'INSERT INTO gelang (id, pekerja_id, status, jam_kerja, battery, aktivitas_terakhir, sumber_data)
                 VALUES (?, NULL, ?, ?, 95, ?, ?)'
            )->execute([$gelangId, 'Tidak Aktif', null, $now, 'manual']);
            api_ok(['id' => $gelangId], 'Gelang terdaftar.');
        }

        if ($action === 'getar') {
            $gelangId    = api_str(api_in('gelangId', ''));
            $pola        = api_str(api_in('pola', ''), '5 Detik Hidup — 5 Detik Mati (Berulang)');
            $keterangan  = api_str(api_in('keterangan', ''));
            $sumberData  = api_str(api_in('sumberData', 'manual'), 'manual');

            if ($gelangId === '') {
                api_fail('gelangId wajib diisi.');
            }

            require_once __DIR__ . '/_perintah_getar.php';
            $hasil = perintah_getar_simpan($pdo, $gelangId, $pola, $keterangan, $sumberData);
            api_ok($hasil, 'Perintah getar masuk antrean.');
        }

        if ($action === 'offline') {
            $gelangId = api_str(api_in('gelangId', ''));
            if ($gelangId === '') {
                api_fail('gelangId wajib diisi.');
            }
            $pdo->prepare('UPDATE gelang SET status = ?, aktivitas_terakhir = ? WHERE id = ?')
                ->execute(['Tidak Aktif', $now, $gelangId]);
            api_ok(['id' => $gelangId], 'Status gelang diubah menjadi tidak aktif.');
        }

        api_fail('action tidak dikenal. Gunakan: assign, unassign, create, getar, offline.');
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $id = api_str(api_in('id', ''));
        if ($id === '') {
            api_fail('id gelang wajib diisi.');
        }
        $fields = [];
        $params = [];
        if (array_key_exists('status', api_input())) {
            $fields[] = 'status = ?';
            $params[] = api_str(api_in('status'), 'Tidak Aktif');
        }
        if (array_key_exists('battery', api_input())) {
            $fields[] = 'battery = ?';
            $params[] = (int) api_in('battery', 95);
        }
        if (array_key_exists('aktivitasTerakhir', api_input())) {
            $fields[] = 'aktivitas_terakhir = ?';
            $params[] = api_str(api_in('aktivitasTerakhir'), api_now());
        }
        if (array_key_exists('pekerja', api_input())) {
            $fields[] = 'pekerja_id = ?';
            $params[] = api_str(api_in('pekerja')) ?: null;
        }
        if (array_key_exists('jamKerja', api_input())) {
            $fields[] = 'jam_kerja = ?';
            $params[] = api_str(api_in('jamKerja')) ?: null;
        }
        if (!$fields) {
            api_fail('Tidak ada field yang diubah.');
        }
        $params[] = $id;
        $pdo->prepare('UPDATE gelang SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);

        $gStmt = $pdo->prepare('SELECT * FROM gelang WHERE id = ?');
        $gStmt->execute([$id]);
        $g = $gStmt->fetch();
        if (!$g) {
            api_fail('Gelang tidak ditemukan.', 404);
        }
        api_ok(gelang_row_to_obj($g), 'Gelang diperbarui.');
    }

    api_method_not_allowed(['GET', 'POST', 'PUT', 'PATCH']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
