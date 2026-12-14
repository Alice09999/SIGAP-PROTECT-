<?php
/**
 * api/kamera.php — State kamera CCTV & status APD per kamera
 *
 * GET   -> { states: {0:{missing,verified,pekerjaId}, ...},
 *            lokasi: {0:"nama tempat", ...} }
 * PUT   -> perbarui seluruh state (dipakai tombol simulasi & klik APD)
 *
 * Field `updatedBy` menandai sumber perubahan:
 *   'simulasi' => tombol simulasi di dashboard ( ikut di-reset )
 *   'ai_cctv'  => hasil deteksi AI asli ( TIDAK ikut di-reset )
 *   'manual'   => perubahan manual pengawas
 */

require_once __DIR__ . '/_bootstrap.php';

function kamera_state_obj(array $r): array
{
    return [
        'missing'   => api_json_array($r['missing_json'] ?? null),
        'verified'  => $r['verified'] ?: 'pasti',
        'pekerjaId' => $r['pekerja_id'],
    ];
}

try {
    $pdo    = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT * FROM kamera ORDER BY nomor ASC');
        $states = [];
        $lokasi = [];
        $latestPerCam = [];

        // Ambil deteksi AI terbaru per kamera dari deteksi_cctv
        $detStmt = $pdo->query('SELECT * FROM deteksi_cctv ORDER BY id DESC');
        foreach ($detStmt->fetchAll() as $d) {
            $camId = $d['camera_id'];
            if (!isset($latestPerCam[$camId])) {
                $latestPerCam[$camId] = $d;
            }
        }

        // Deteksi paling akhir di seluruh sistem
        $globalLatest = $pdo->query('SELECT * FROM deteksi_cctv ORDER BY id DESC LIMIT 1')->fetch() ?: null;

        foreach ($stmt->fetchAll() as $r) {
            $idx = (int) $r['nomor'] - 1;
            $kode = $r['kode'];
            $states[$idx] = kamera_state_obj($r);
            $states[$idx]['updatedBy'] = $r['updated_by'];
            $lokasi[$idx] = $r['nama_tempat'];

            // Lampirkan data deteksi riil dari deteksi_cctv jika ada
            if (isset($latestPerCam[$kode])) {
                $d = $latestPerCam[$kode];
                $states[$idx]['latestDetection'] = [
                    'id'          => (int) $d['id'],
                    'cameraId'    => $d['camera_id'],
                    'workerId'    => $d['worker_id'],
                    'apd'         => [
                        'helm'   => (int) $d['apd_helm'],
                        'rompi'  => (int) $d['apd_rompi'],
                        'sepatu' => (int) $d['apd_sepatu'],
                    ],
                    'confidence'  => $d['confidence'] !== null ? (float) $d['confidence'] : null,
                    'label'       => $d['label'],
                    'diterimaPada'=> $d['diterima_pada'],
                ];

                // Jika kamera ditandai ai_cctv, pastikan status APD dan missing sesuai data riil deteksi_cctv
                if ($r['updated_by'] === 'ai_cctv') {
                    $realMissing = [];
                    if ((int) $d['apd_helm'] === 0)   $realMissing[] = 'helm';
                    if ((int) $d['apd_rompi'] === 0)  $realMissing[] = 'rompi';
                    if ((int) $d['apd_sepatu'] === 0) $realMissing[] = 'sepatu';
                    $states[$idx]['missing'] = $realMissing;
                    $states[$idx]['pekerjaId'] = $d['worker_id'];
                    $states[$idx]['confidence'] = $d['confidence'] !== null ? (float) $d['confidence'] : null;
                    $states[$idx]['label'] = $d['label'];
                    $states[$idx]['diterimaPada'] = $d['diterima_pada'];
                }
            } else {
                $states[$idx]['latestDetection'] = null;
            }
        }

        $latestDetectionOut = null;
        if ($globalLatest) {
            $latestDetectionOut = [
                'id'          => (int) $globalLatest['id'],
                'cameraId'    => $globalLatest['camera_id'],
                'workerId'    => $globalLatest['worker_id'],
                'apd'         => [
                    'helm'   => (int) $globalLatest['apd_helm'],
                    'rompi'  => (int) $globalLatest['apd_rompi'],
                    'sepatu' => (int) $globalLatest['apd_sepatu'],
                ],
                'confidence'  => $globalLatest['confidence'] !== null ? (float) $globalLatest['confidence'] : null,
                'label'       => $globalLatest['label'],
                'diterimaPada'=> $globalLatest['diterima_pada'],
            ];
        }

        api_ok([
            'states'          => $states,
            'lokasi'          => $lokasi,
            'latestDetection' => $latestDetectionOut,
        ]);
    }

    if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
        $states    = api_in('states', null);
        $lokasi    = api_in('lokasi', null);
        $updatedBy = api_str(api_in('updatedBy', 'simulasi'), 'simulasi');

        if (!is_array($states) && !is_array($lokasi)) {
            api_fail('Field states atau lokasi wajib dikirim.');
        }

        if (is_array($states)) {
            foreach ($states as $idx => $st) {
                $nomor = (int) $idx + 1;
                $missing = is_array($st['missing'] ?? null) ? $st['missing'] : [];
                $verified = api_str($st['verified'] ?? '', 'pasti');
                $pekerjaId = api_str($st['pekerjaId'] ?? '', '');

                // Lindungi data nyata: Simulasi TIDAK BOLEH menimpa kamera berstatus ai_cctv
                if ($updatedBy === 'simulasi') {
                    $pdo->prepare(
                        'UPDATE kamera SET missing_json = ?, verified = ?, pekerja_id = ?, updated_by = ?
                         WHERE nomor = ? AND updated_by <> "ai_cctv"'
                    )->execute([
                        json_encode(array_values($missing)),
                        $verified,
                        $pekerjaId !== '' ? $pekerjaId : null,
                        $updatedBy,
                        $nomor,
                    ]);
                } else {
                    $pdo->prepare(
                        'UPDATE kamera SET missing_json = ?, verified = ?, pekerja_id = ?, updated_by = ?
                         WHERE nomor = ?'
                    )->execute([
                        json_encode(array_values($missing)),
                        $verified,
                        $pekerjaId !== '' ? $pekerjaId : null,
                        $updatedBy,
                        $nomor,
                    ]);
                }
            }
        }

        if (is_array($lokasi)) {
            foreach ($lokasi as $idx => $nama) {
                $nomor = (int) $idx + 1;
                $nama  = api_str($nama, '');
                if ($nama === '') {
                    continue;
                }
                // Perubahan nama tempat TIDAK mengubah penanda sumber data
                // state APD (updated_by), agar reset simulasi tetap bekerja.
                $pdo->prepare('UPDATE kamera SET nama_tempat = ? WHERE nomor = ?')
                    ->execute([$nama, $nomor]);
            }
        }

        // Kembalikan state terbaru
        $stmt = $pdo->query('SELECT * FROM kamera ORDER BY nomor ASC');
        $statesOut = [];
        $lokasiOut = [];
        foreach ($stmt->fetchAll() as $r) {
            $idx = (int) $r['nomor'] - 1;
            $statesOut[$idx] = kamera_state_obj($r);
            $statesOut[$idx]['updatedBy'] = $r['updated_by'];
            $lokasiOut[$idx] = $r['nama_tempat'];
        }
        api_ok(['states' => $statesOut, 'lokasi' => $lokasiOut], 'State kamera diperbarui.');
    }

    api_method_not_allowed(['GET', 'PUT', 'PATCH', 'POST']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
