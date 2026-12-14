<?php
/**
 * api/insiden.php — Peringatan & Insiden
 *
 * GET    ?q=&jenis=&status=&limit=   -> daftar insiden
 * POST                                -> tambah insiden (simulasi / hasil deteksi)
 * PUT/PATCH {id, ...}                 -> ubah status/catatan insiden
 */

require_once __DIR__ . '/_bootstrap.php';

function insiden_row_to_obj(array $r): array
{
    return [
        'id'         => $r['id'],
        'waktu'      => $r['waktu'],
        'pekerjaId'  => $r['pekerja_id'],
        'jenis'      => $r['jenis'],
        'prioritas'  => $r['prioritas'],
        'status'     => $r['status'],
        'sumber'     => $r['sumber'],
        'keterangan' => $r['keterangan'],
        'catatan'    => $r['catatan'],
        'apd'        => [
            'helm'   => (bool) $r['apd_helm'],
            'rompi'  => (bool) $r['apd_rompi'],
            'sepatu' => (bool) $r['apd_sepatu'],
        ],
        'sumberData' => $r['sumber_data'],
    ];
}

try {
    $pdo    = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        $sql    = 'SELECT * FROM insiden';
        $where  = [];
        $params = [];

        $q = api_str(api_in('q', ''));
        if ($q !== '') {
            $where[]  = '(id LIKE ? OR jenis LIKE ? OR IFNULL(keterangan,"") LIKE ? OR IFNULL(pekerja_id,"") LIKE ?)';
            $like     = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $jenis = api_str(api_in('jenis', ''));
        if ($jenis !== '') {
            $where[]  = 'jenis = ?';
            $params[] = $jenis;
        }
        $status = api_str(api_in('status', ''));
        if ($status !== '') {
            $where[]  = 'status = ?';
            $params[] = $status;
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

        $data = array_map('insiden_row_to_obj', $stmt->fetchAll());
        api_ok($data);
    }

    if ($method === 'POST') {
        $id        = api_str(api_in('id', ''));
        $pekerjaId = api_str(api_in('pekerjaId', ''));
        $jenis     = api_str(api_in('jenis', ''));
        $prioritas = api_str(api_in('prioritas', 'Sedang'), 'Sedang');
        $status    = api_str(api_in('status', 'Baru'), 'Baru');
        $sumber    = api_str(api_in('sumber', '-'), '-');
        $ket       = api_str(api_in('keterangan', ''));
        $catatan   = api_str(api_in('catatan', ''));
        $waktu     = api_str(api_in('waktu', ''), api_now());
        $sumberData = api_str(api_in('sumberData', 'manual'), 'manual');
        $apd       = is_array(api_in('apd', null)) ? api_in('apd') : [];

        if ($jenis === '') {
            api_fail('jenis insiden wajib diisi.');
        }

        $newId = db_insert($pdo, 'insiden', [
            'id'          => $id,
            'waktu'       => $waktu,
            'pekerja_id'  => $pekerjaId !== '' ? $pekerjaId : null,
            'jenis'       => $jenis,
            'prioritas'   => $prioritas,
            'status'      => $status,
            'sumber'      => $sumber,
            'keterangan'  => $ket,
            'catatan'     => $catatan,
            'apd_helm'    => isset($apd['helm']) ? (int) (bool) $apd['helm'] : 1,
            'apd_rompi'   => isset($apd['rompi']) ? (int) (bool) $apd['rompi'] : 1,
            'apd_sepatu'  => isset($apd['sepatu']) ? (int) (bool) $apd['sepatu'] : 1,
            'sumber_data' => $sumberData,
        ], 'INC-', 'id');

        $row = $pdo->prepare('SELECT * FROM insiden WHERE id = ?');
        $row->execute([$newId]);
        api_ok(insiden_row_to_obj($row->fetch()), 'Insiden tercatat.');
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $id = api_str(api_in('id', ''));
        if ($id === '') {
            api_fail('id insiden wajib diisi.');
        }

        $exists = $pdo->prepare('SELECT id FROM insiden WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetch()) {
            api_fail('Insiden tidak ditemukan.', 404);
        }

        $fields = [];
        $params = [];
        foreach (['status' => 'status', 'catatan' => 'catatan', 'keterangan' => 'keterangan'] as $key => $col) {
            if (array_key_exists($key, api_input())) {
                $fields[] = "`{$col}` = ?";
                $params[] = api_str(api_in($key));
            }
        }
        if (!$fields) {
            api_fail('Tidak ada field yang diubah.');
        }
        $params[] = $id;
        $pdo->prepare('UPDATE insiden SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);

        $row = $pdo->prepare('SELECT * FROM insiden WHERE id = ?');
        $row->execute([$id]);
        api_ok(insiden_row_to_obj($row->fetch()), 'Insiden diperbarui.');
    }

    api_method_not_allowed(['GET', 'POST', 'PUT', 'PATCH']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
