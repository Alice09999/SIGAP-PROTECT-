<?php
/**
 * api/vibrate.php — Perintah getar personal (motor V919) ke gelang
 *
 * POST { gelangId, pola?, keterangan?, sumberData? }
 *
 * Menyimpan perintah ke tabel `perintah_getar` dan, bila broker MQTT
 * aktif, langsung menerbitkannya ke topik:
 *   sigap/band/<gelangId>/vibrate
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_perintah_getar.php';

try {
    if (api_method() !== 'POST') {
        api_method_not_allowed(['POST']);
    }

    $pdo       = sigap_db();
    $gelangId  = api_str(api_in('gelangId', ''));
    $pola      = api_str(api_in('pola', ''), '5 Detik Hidup — 5 Detik Mati (Berulang)');
    $ket       = api_str(api_in('keterangan', ''));
    $sumber    = api_str(api_in('sumberData', 'manual'), 'manual');

    if ($gelangId === '') {
        api_fail('gelangId wajib diisi.');
    }

    // Pastikan gelang dikenal sistem
    $chk = $pdo->prepare('SELECT id FROM gelang WHERE id = ?');
    $chk->execute([$gelangId]);
    if (!$chk->fetch()) {
        api_fail('Gelang tidak ditemukan. Daftarkan dulu melalui halaman Absensi & Gelang.', 404);
    }

    $hasil = perintah_getar_simpan($pdo, $gelangId, $pola, $ket, $sumber);
    api_ok($hasil, 'Perintah getar diproses.');
} catch (Throwable $e) {
    api_handle_exception($e);
}
