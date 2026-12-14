<?php
// tools/test_ingest.php — skrip uji internal (bukan bagian aplikasi)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/api.php';
require_once __DIR__ . '/../config/mqtt.php';

$pdo = sigap_db();

$stage = 'mulai';
try {
    $stage = 'insert insiden';
    $id = db_insert($pdo, 'insiden', [
        'id' => '',
        'waktu' => api_now(),
        'pekerja_id' => 'WRK-002',
        'jenis' => 'Pelanggaran APD',
        'prioritas' => 'Sedang',
        'status' => 'Baru',
        'sumber' => 'CAM-03',
        'keterangan' => 'tes',
        'catatan' => '',
        'apd_helm' => 0,
        'apd_rompi' => 1,
        'apd_sepatu' => 0,
        'sumber_data' => 'ai_cctv',
    ], 'INC-', 'id');
    echo "insiden OK: $id\n";

    $stage = 'insert notifikasi';
    $nid = db_insert($pdo, 'notifikasi', [
        'id' => '',
        'waktu' => api_now(),
        'judul' => 'tes',
        'pesan' => 'tes',
        'jenis' => 'peringatan',
        'dibaca' => 0,
        'insiden_id' => $id,
        'sumber_data' => 'ai_cctv',
    ], 'NOTIF-', 'id');
    echo "notifikasi OK: $nid\n";

    $stage = 'insert riwayat';
    $rid = db_insert($pdo, 'riwayat', [
        'id' => '',
        'waktu' => api_now(),
        'kategori' => 'Insiden',
        'aktivitas' => 'tes',
        'detail' => 'tes',
        'user' => 'Sistem',
        'sumber_data' => 'ai_cctv',
    ], 'LOG-', 'id');
    echo "riwayat OK: $rid\n";

    // bersihkan tes
    $pdo->prepare('DELETE FROM notifikasi WHERE id = ?')->execute([$nid]);
    $pdo->prepare('DELETE FROM riwayat WHERE id = ?')->execute([$rid]);
    $pdo->prepare('DELETE FROM insiden WHERE id = ?')->execute([$id]);
    echo "bersih OK\n";
} catch (Throwable $e) {
    echo "GAGAL pada tahap [$stage]: " . $e->getCode() . ' - ' . $e->getMessage() . "\n";
}
