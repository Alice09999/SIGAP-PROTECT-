<?php
/**
 * api/_perintah_getar.php — Logika bersama pengiriman perintah getar
 * ke gelang ESP32 (antrean database + publikasi MQTT bila broker aktif).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/mqtt.php';

/**
 * @return array{gelangId:string, pola:string, status:string, mode:string, detail:string}
 */
function perintah_getar_simpan(
    PDO $pdo,
    string $gelangId,
    string $pola = '5 Detik Hidup — 5 Detik Mati (Berulang)',
    string $keterangan = '',
    string $sumberData = 'simulasi'
): array {
    $stmt = $pdo->prepare(
        'INSERT INTO perintah_getar (gelang_id, pola, keterangan, status, sumber_data)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$gelangId, $pola, $keterangan !== '' ? $keterangan : null, 'pending', $sumberData]);
    $id = (int) $pdo->lastInsertId();

    $hasil = mqtt_publish_vibrate($gelangId, $pola);

    $status = $hasil['mode'] === 'mqtt' ? 'sent' : 'pending';
    if ($id > 0) {
        $pdo->prepare('UPDATE perintah_getar SET status = ? WHERE id = ?')
            ->execute([$status, $id]);
    }

    return [
        'gelangId' => $gelangId,
        'pola'     => $pola,
        'status'   => $status,
        'mode'     => $hasil['mode'],
        'detail'   => $hasil['detail'],
    ];
}
