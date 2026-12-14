<?php
/**
 * api/stats.php — Statistik ringkas untuk kartu dashboard
 *
 * GET -> { totalPekerja, gelangAktif, pelanggaranAPD, dugaanJatuh,
 *          sos, perangkatOffline, insidenAktif, notifBelumDibaca,
 *          riwayatTotal, telemetriTotal, deteksiCctvTotal }
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    $pdo = sigap_db();

    // Sinkronkan status perangkat yang heartbeat-nya telah kedaluwarsa (> 2 menit)
    $pdo->exec(
        "UPDATE gelang 
         SET status = 'Tidak Aktif' 
         WHERE status = 'Aktif' 
           AND last_heartbeat IS NOT NULL 
           AND last_heartbeat < (NOW() - INTERVAL 120 SECOND)"
    );

    $one = function (string $sql) use ($pdo) {
        $stmt = $pdo->query($sql);
        return (int) $stmt->fetchColumn();
    };

    $data = [
        'totalPekerja'      => $one('SELECT COUNT(*) FROM pekerja'),
        'gelangAktif'       => $one("SELECT COUNT(*) FROM gelang WHERE status = 'Aktif'"),
        'gelangTotal'       => $one('SELECT COUNT(*) FROM gelang'),
        'pelanggaranAPD'    => $one("SELECT COUNT(*) FROM insiden WHERE jenis = 'Pelanggaran APD'"),
        'dugaanJatuh'       => $one("SELECT COUNT(*) FROM insiden WHERE jenis = 'Dugaan Jatuh'"),
        'sos'               => $one("SELECT COUNT(*) FROM insiden WHERE jenis = 'SOS'"),
        'perangkatOffline'  => $one("SELECT COUNT(*) FROM insiden WHERE jenis = 'Perangkat Offline'"),
        'insidenAktif'      => $one("SELECT COUNT(*) FROM insiden WHERE status NOT IN ('Selesai','Alarm Palsu')"),
        'insidenTotal'      => $one('SELECT COUNT(*) FROM insiden'),
        'notifBelumDibaca'  => $one('SELECT COUNT(*) FROM notifikasi WHERE dibaca = 0'),
        'riwayatTotal'      => $one('SELECT COUNT(*) FROM riwayat'),
        'telemetriTotal'    => $one('SELECT COUNT(*) FROM telemetri'),
        'deteksiCctvTotal'  => $one('SELECT COUNT(*) FROM deteksi_cctv'),
        'deteksiLatestId'   => $one('SELECT IFNULL(MAX(id), 0) FROM deteksi_cctv'),
        'insidenLatestId'   => (string) ($pdo->query("SELECT IFNULL(MAX(id), '') FROM insiden")->fetchColumn() ?: ''),
        'insidenLastStatus' => (string) ($pdo->query("SELECT IFNULL(MAX(CONCAT(id, '-', status, '-', waktu)), '') FROM insiden")->fetchColumn() ?: ''),
        'kameraLastUpdate'  => (string) ($pdo->query("SELECT IFNULL(MAX(CONCAT(nomor, '-', updated_by, '-', IFNULL(updated_at, ''))), '') FROM kamera")->fetchColumn() ?: ''),
    ];

    api_ok($data);
} catch (Throwable $e) {
    api_handle_exception($e);
}
