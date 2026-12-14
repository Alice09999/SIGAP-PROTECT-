<?php
/**
 * api/pekerja.php — Data Pekerja
 *
 * GET    ?q=&divisi=&status=   -> daftar pekerja
 * POST                            -> tambah pekerja
 * PUT    / PATCH                  -> ubah pekerja (butuh field id)
 * DELETE ?id= / body {id}        -> hapus pekerja
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    $pdo   = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        $sql    = 'SELECT * FROM pekerja';
        $where  = [];
        $params = [];

        $q = api_str(api_in('q', ''));
        if ($q !== '') {
            $where[]  = '(id LIKE ? OR nama LIKE ? OR IFNULL(gelang_id, "") LIKE ?)';
            $like     = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $divisi = api_str(api_in('divisi', ''));
        if ($divisi !== '') {
            $where[]  = 'divisi = ?';
            $params[] = $divisi;
        }
        $status = api_str(api_in('status', ''));
        if ($status !== '') {
            $where[]  = 'status = ?';
            $params[] = $status;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id ASC';

        $rows = $pdo->prepare($sql);
        $rows->execute($params);

        $data = [];
        foreach ($rows->fetchAll() as $r) {
            $data[] = [
                'id'       => $r['id'],
                'nama'     => $r['nama'],
                'divisi'   => $r['divisi'],
                'gelang'   => $r['gelang_id'],
                'status'   => $r['status'],
                'jamKerja' => $r['jam_kerja'],
                'foto'     => $r['foto'],
            ];
        }
        api_ok($data);
    }

    if ($method === 'POST') {
        $id     = api_str(api_in('id', ''));
        $nama   = api_str(api_in('nama', ''));
        $divisi = api_str(api_in('divisi', '-'), '-');
        $gelang = api_str(api_in('gelang', ''));
        $status = api_str(api_in('status', 'Aktif'), 'Aktif');
        $jam    = api_str(api_in('jamKerja', ''));
        $foto   = api_str(api_in('foto', ''));

        if ($nama === '') {
            api_fail('Nama pekerja wajib diisi.');
        }
        if ($id === '') {
            $id = db_next_kode($pdo, 'pekerja', 'id', 'WRK-');
        }
        if ($gelang !== '') {
            $gChk = $pdo->prepare('SELECT id FROM gelang WHERE id = ?');
            $gChk->execute([$gelang]);
            if (!$gChk->fetch()) {
                api_fail('Gelang "' . $gelang . '" belum terdaftar. Daftarkan dulu lewat halaman Absensi & Gelang.', 422);
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO pekerja (id, nama, divisi, gelang_id, status, jam_kerja, foto, sumber_data)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $id, $nama, $divisi,
            $gelang !== '' ? $gelang : null,
            $status, $jam !== '' ? $jam : null,
            $foto !== '' ? $foto : null,
            'manual',
        ]);

        api_ok([
            'id' => $id, 'nama' => $nama, 'divisi' => $divisi,
            'gelang' => $gelang !== '' ? $gelang : null,
            'status' => $status, 'jamKerja' => $jam !== '' ? $jam : null,
            'foto' => $foto !== '' ? $foto : null,
        ], 'Pekerja berhasil ditambahkan.');
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $id = api_str(api_in('id', ''));
        if ($id === '') {
            api_fail('id pekerja wajib diisi.');
        }

        $exists = $pdo->prepare('SELECT id FROM pekerja WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetch()) {
            api_fail('Pekerja tidak ditemukan.', 404);
        }

        $fields = [];
        $params = [];
        $map    = [
            'nama'      => 'nama',
            'divisi'    => 'divisi',
            'status'    => 'status',
            'jam_kerja' => 'jamKerja',
            'gelang_id' => 'gelang',
            'foto'      => 'foto',
        ];
        foreach ($map as $col => $key) {
            if (array_key_exists($key, api_input())) {
                $val       = api_str(api_in($key), $col === 'divisi' ? '-' : '');
                $fields[]  = "`{$col}` = ?";
                $params[]  = ($col === 'gelang_id' || $col === 'jam_kerja' || $col === 'foto')
                    ? ($val !== '' ? $val : null)
                    : $val;
            }
        }
        if (!$fields) {
            api_fail('Tidak ada field yang diubah.');
        }
        $params[] = $id;
        try {
            $pdo->prepare('UPDATE pekerja SET ' . implode(', ', $fields) . ' WHERE id = ?')
                ->execute($params);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' && stripos($e->getMessage(), 'FOREIGN KEY') !== false) {
                api_fail('Gelang terkait tidak ditemukan. Daftarkan dulu lewat halaman Absensi & Gelang.', 422);
            }
            throw $e;
        }

        $row = $pdo->prepare('SELECT * FROM pekerja WHERE id = ?');
        $row->execute([$id]);
        $r = $row->fetch();
        api_ok([
            'id' => $r['id'], 'nama' => $r['nama'], 'divisi' => $r['divisi'],
            'gelang' => $r['gelang_id'], 'status' => $r['status'],
            'jamKerja' => $r['jam_kerja'], 'foto' => $r['foto'],
        ], 'Data pekerja diperbarui.');
    }

    if ($method === 'DELETE') {
        $id = api_str(api_in('id', ''));
        if ($id === '') {
            api_fail('id pekerja wajib diisi.');
        }
        $stmt = $pdo->prepare('DELETE FROM pekerja WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            api_fail('Pekerja tidak ditemukan.', 404);
        }
        api_ok(['id' => $id], 'Pekerja dihapus.');
    }

    api_method_not_allowed(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
