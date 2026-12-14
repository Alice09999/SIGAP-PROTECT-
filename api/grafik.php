<?php
/**
 * api/grafik.php — Data grafik batang insiden 7 hari terakhir
 *
 * GET -> [ { label: "Sen", tanggal: "2026-11-16",
 *            pelanggaran: n, jatuh: n, sos: n }, ... ] (7 entri, terlama -> terbaru)
 *
 * Catatan: angka dihitung langsung dari tabel `insiden` (bukan data dummy).
 *          Saat database masih kosong, seluruh nilai = 0.
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    $pdo = sigap_db();

    $hariId = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $data   = [];

    for ($i = 6; $i >= 0; $i--) {
        $tanggal = date('Y-m-d', strtotime("-{$i} day"));
        $stmt = $pdo->prepare(
            'SELECT
                SUM(CASE WHEN jenis = "Pelanggaran APD" THEN 1 ELSE 0 END) AS apd,
                SUM(CASE WHEN jenis = "Dugaan Jatuh"    THEN 1 ELSE 0 END) AS jatuh,
                SUM(CASE WHEN jenis = "SOS"             THEN 1 ELSE 0 END) AS sos
             FROM insiden
             WHERE DATE(created_at) = ?'
        );
        $stmt->execute([$tanggal]);
        $row = $stmt->fetch() ?: [];

        $data[] = [
            'label'        => $hariId[(int) date('w', strtotime($tanggal))],
            'tanggal'      => $tanggal,
            'pelanggaran'  => (int) ($row['apd'] ?? 0),
            'jatuh'        => (int) ($row['jatuh'] ?? 0),
            'sos'          => (int) ($row['sos'] ?? 0),
        ];
    }

    api_ok($data);
} catch (Throwable $e) {
    api_handle_exception($e);
}
