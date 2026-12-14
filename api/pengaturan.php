<?php
/**
 * api/pengaturan.php — Profil pengawas K3 & preferensi
 *
 * GET          -> objek pengaturan
 * PUT/PATCH    -> perbarui pengaturan
 */

require_once __DIR__ . '/_bootstrap.php';

function pengaturan_row_to_obj(array $r): array
{
    return [
        'namaPengawas'   => $r['nama_pengawas'],
        'jabatan'        => $r['jabatan'],
        'email'          => $r['email'],
        'namaPerusahaan' => $r['nama_perusahaan'],
        'lokasiProyek'   => $r['lokasi_proyek'],
        'modeDemo'       => (bool) $r['mode_demo'],
        'animasi'        => (bool) $r['animasi'],
        'suara'          => (bool) $r['suara'],
    ];
}

try {
    $pdo    = sigap_db();
    $method = api_method();

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT * FROM pengaturan WHERE id = 1');
        $row  = $stmt->fetch();
        if (!$row) {
            $pdo->exec("INSERT INTO pengaturan (id) VALUES (1)");
            $row = $pdo->query('SELECT * FROM pengaturan WHERE id = 1')->fetch();
        }
        api_ok(pengaturan_row_to_obj($row));
    }

    if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
        $map = [
            'namaPengawas'   => 'nama_pengawas',
            'jabatan'        => 'jabatan',
            'email'          => 'email',
            'namaPerusahaan' => 'nama_perusahaan',
            'lokasiProyek'   => 'lokasi_proyek',
        ];
        $fields = [];
        $params = [];
        foreach ($map as $key => $col) {
            if (array_key_exists($key, api_input())) {
                $fields[] = "`{$col}` = ?";
                $params[] = api_str(api_in($key));
            }
        }
        foreach (['modeDemo' => 'mode_demo', 'animasi' => 'animasi', 'suara' => 'suara'] as $key => $col) {
            if (array_key_exists($key, api_input())) {
                $fields[] = "`{$col}` = ?";
                $params[] = api_in($key) ? 1 : 0;
            }
        }
        if (!$fields) {
            api_fail('Tidak ada field yang diubah.');
        }
        $pdo->prepare('UPDATE pengaturan SET ' . implode(', ', $fields) . ' WHERE id = 1')->execute($params);

        $row = $pdo->query('SELECT * FROM pengaturan WHERE id = 1')->fetch();
        api_ok(pengaturan_row_to_obj($row), 'Pengaturan tersimpan.');
    }

    api_method_not_allowed(['GET', 'PUT', 'PATCH', 'POST']);
} catch (Throwable $e) {
    api_handle_exception($e);
}
