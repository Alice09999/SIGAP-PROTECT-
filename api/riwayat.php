<?php
/**
 * api/riwayat.php — Log audit aktivitas
 *
 * GET ?q=&kategori=&limit=   -> daftar log
 * POST                       -> tambah log
 */

require_once __DIR__ . '/_bootstrap.php';

function riwayat_row_to_obj(array $r): array
{
    return [
        'id'         => $r['id'],
        'waktu'      => $r['waktu'],
        'kategori'   => $r['kategori'],
        'aktivitas'  => $r['aktivitas'],
        'detail'     => $r['detail'],
        'user'       => $r['user'],
        'sumberData' => $r['sumber_data'],
    ];
}

try {
    $pdo    = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        $sql    = 'SELECT * FROM riwayat';
        $where  = [];
        $params = [];

        $q = api_str(api_in('q', ''));
        if ($q !== '') {
            $where[]  = '(id LIKE ? OR aktivitas LIKE ? OR IFNULL(detail,"") LIKE ? OR `user` LIKE ?)';
            $like     = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $kategori = api_str(api_in('kategori', ''));
        if ($kategori !== '') {
            $where[]  = 'kategori = ?';
            $params[] = $kategori;
        }
        $sumberData = api_str(api_in('sumberData', ''));
        if ($sumberData !== '') {
            $where[]  = 'sumber_data = ?';
            $params[] = $sumberData;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $limit = (int) api_in('limit', 0);
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        api_ok(array_map('riwayat_row_to_obj', $stmt->fetchAll()));
    }

    if ($method === 'POST') {
        $id          = api_str(api_in('id', ''));
        $waktu       = api_str(api_in('waktu', ''), api_now());
        $kategori    = api_str(api_in('kategori', 'Sistem'), 'Sistem');
        $aktivitas   = api_str(api_in('aktivitas', ''));
        $detail      = api_str(api_in('detail', ''));
        $user        = api_str(api_in('user', ''), 'Sistem');
        $sumberData  = api_str(api_in('sumberData', 'manual'), 'manual');

        if ($aktivitas === '') {
            api_fail('aktivitas wajib diisi.');
        }

        $newId = db_insert($pdo, 'riwayat', [
            'id'          => $id,
            'waktu'       => $waktu,
            'kategori'    => $kategori,
            'aktivitas'   => $aktivitas,
            'detail'      => $detail,
            'user'        => $user,
            'sumber_data' => $sumberData,
        ], 'LOG-', 'id');

        $row = $pdo->prepare('SELECT * FROM riwayat WHERE id = ?');
        $row->execute([$newId]);
        api_ok(riwayat_row_to_obj($row->fetch()), 'Log tersimpan.');
    }

    api_method_not_allowed(['GET', 'POST']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
