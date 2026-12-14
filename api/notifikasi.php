<?php
/**
 * api/notifikasi.php — Notifikasi topbar
 *
 * GET                                  -> daftar notifikasi
 * POST                                 -> tambah notifikasi
 * PATCH {id} / {semua:true}            -> tandai sudah dibaca
 */

require_once __DIR__ . '/_bootstrap.php';

function notif_row_to_obj(array $r): array
{
    return [
        'id'         => $r['id'],
        'waktu'      => $r['waktu'],
        'judul'      => $r['judul'],
        'pesan'      => $r['pesan'],
        'jenis'      => $r['jenis'],
        'dibaca'     => (bool) $r['dibaca'],
        'insidenId'  => $r['insiden_id'],
        'sumberData' => $r['sumber_data'],
    ];
}

try {
    $pdo    = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT * FROM notifikasi ORDER BY created_at DESC, id DESC');
        $rows = $stmt->fetchAll();
        api_ok([
            'items'      => array_map('notif_row_to_obj', $rows),
            'belumDibaca'=> count(array_filter($rows, fn($r) => !$r['dibaca'])),
        ]);
    }

    if ($method === 'POST') {
        $id        = api_str(api_in('id', ''));
        $waktu     = api_str(api_in('waktu', ''), api_now());
        $judul     = api_str(api_in('judul', ''));
        $pesan     = api_str(api_in('pesan', ''));
        $jenis     = api_str(api_in('jenis', 'info'), 'info');
        $insidenId = api_str(api_in('insidenId', ''));
        $sumberData = api_str(api_in('sumberData', 'manual'), 'manual');

        if ($judul === '') {
            api_fail('judul notifikasi wajib diisi.');
        }

        $newId = db_insert($pdo, 'notifikasi', [
            'id'          => $id,
            'waktu'       => $waktu,
            'judul'       => $judul,
            'pesan'       => $pesan,
            'jenis'       => $jenis,
            'dibaca'      => 0,
            'insiden_id'  => $insidenId !== '' ? $insidenId : null,
            'sumber_data' => $sumberData,
        ], 'NOTIF-', 'id');

        $row = $pdo->prepare('SELECT * FROM notifikasi WHERE id = ?');
        $row->execute([$newId]);
        api_ok(notif_row_to_obj($row->fetch()), 'Notifikasi tercatat.');
    }

    if ($method === 'PATCH' || $method === 'PUT') {
        if (api_in('semua', false)) {
            $pdo->exec('UPDATE notifikasi SET dibaca = 1 WHERE dibaca = 0');
            api_ok(null, 'Semua notifikasi ditandai dibaca.');
        }

        $id = api_str(api_in('id', ''));
        if ($id === '') {
            api_fail('id notifikasi wajib diisi.');
        }
        $stmt = $pdo->prepare('UPDATE notifikasi SET dibaca = 1 WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            $chk = $pdo->prepare('SELECT id FROM notifikasi WHERE id = ?');
            $chk->execute([$id]);
            if (!$chk->fetch()) {
                api_fail('Notifikasi tidak ditemukan.', 404);
            }
        }
        api_ok(['id' => $id], 'Notifikasi ditandai dibaca.');
    }

    api_method_not_allowed(['GET', 'POST', 'PATCH', 'PUT']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
