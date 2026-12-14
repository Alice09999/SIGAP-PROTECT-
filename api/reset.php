<?php
/**
 * api/reset.php — Reset HANYA data simulasi/demo
 *
 * POST
 *
 * YANG DIHAPUS (sumber_data = 'simulasi'):
 *   - insiden, riwayat, notifikasi, perintah_getar buatan tombol simulasi
 *   - state kamera CCTV yang diubah oleh simulasi (updated_by = 'simulasi')
 *
 * YANG TIDAK DISENTUH (data nyata / input manual pengawas):
 *   - telemetri (ESP32)      - deteksi_cctv (AI YOLO)
 *   - pekerja & gelang       - insiden/riwayat dari perangkat atau AI
 *   - state kamera hasil deteksi AI (updated_by = 'ai_cctv')
 *   - pengaturan profil pengawas
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    if (api_method() !== 'POST') {
        api_method_not_allowed(['POST']);
    }

    $pdo = sigap_db();

    $hapus = function (string $sql) use ($pdo): int {
        return (int) $pdo->exec($sql);
    };

    $ringkasan = [];

    // 1. Insiden simulasi (satu per satu agar FK notifikasi tidak error)
    $ids = $pdo->query("SELECT id FROM insiden WHERE sumber_data = 'simulasi'")->fetchAll(PDO::FETCH_COLUMN);
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("UPDATE notifikasi SET insiden_id = NULL WHERE insiden_id IN ($in)")->execute($ids);
        $stmt = $pdo->prepare("DELETE FROM insiden WHERE sumber_data = 'simulasi'");
        $stmt->execute();
        $ringkasan['insiden'] = $stmt->rowCount();
    } else {
        $ringkasan['insiden'] = 0;
    }

    $ringkasan['riwayat']      = $hapus("DELETE FROM riwayat WHERE sumber_data = 'simulasi'");
    $ringkasan['notifikasi']   = $hapus("DELETE FROM notifikasi WHERE sumber_data = 'simulasi'");
    $ringkasan['perintahGetar']= $hapus("DELETE FROM perintah_getar WHERE sumber_data = 'simulasi'");

    // 2. State kamera hasil simulasi -> kembalikan ke kondisi awal
    $ringkasan['kamera'] = (int) $pdo->exec(
        "UPDATE kamera SET missing_json = CASE nomor
              WHEN 2 THEN '[\"rompi\"]' ELSE '[]' END,
              verified = 'pasti',
              updated_by = 'simulasi'
         WHERE updated_by <> 'ai_cctv'"
    );

    api_ok($ringkasan, 'Data simulasi direset. Data perangkat (ESP32), AI CCTV, dan data manual pengawas tidak diubah.');
} catch (Throwable $e) {
    api_handle_exception($e);
}
