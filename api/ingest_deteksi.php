<?php
/**
 * api/ingest_deteksi.php — Penerima hasil deteksi AI CCTV (YOLO)
 *
 * POST JSON:
 * {
 *   "camera"     : "CAM-01",        // atau "camera_nomor": 1
 *   "worker_id"  : "WRK-001",       // opsional
 *   "missing"    : ["helm"],        // APD yang TIDAK terpasang: helm|rompi|sepatu
 *   "confidence" : 0.96,            // opsional
 *   "label"      : "tanpa helm",    // opsional
 *   "ts"         : "2026-11-23 10:15:00" // opsional
 * }
 *
 * Dampak:
 *   - selalu menyimpan baris ke tabel `deteksi_cctv` (data nyata, tidak ikut di-reset)
 Conversation Log
 I’m ready to help. Please let me know what you’d like me to work on next.
 
 I see the server restart notice. All background tasks have been halted, and any subagents will resume automatically.
 
 What would you like me to work on next? You can let me know which objective to continue (e.g., restoring assets/js/cctv‑manager.js, updating the dashboard to use real API data, or any other task).
 
 
 INI SUDAH PERMINTAAN YANG LAIN YA! BERIKUT ADALAH FILE PROPOSAL SEMINAR HASIL SAYA!
 
 Nah, saya ingin membuat slide presentasi berdasarkan file berikut ini, tetapi saya ingin isi-an nya itu bukan full tentang teori, penjelasan dll. tetapi memang sudah masuk konteks hasilnya/hanya gambar-gambar saja yang dimasukkan dan penjelasan ringkasnya saja gitu, paham tidak?
 
 dan juga berikut ada file .zip dari source code nya siapa tahu kamu memerlukannya juga.
 
 BERIKAN KEPADA SAYA DALAM BENTUK FILE .docx ya isi-an silde nya. untuk gambar ya ambil dari file PROPOSALNYA
 Saya sedang memeriksa berkas PDF dan perangkat Python untuk mengekstrak seluruh gambar dari laporan Seminar Hasil serta menyusun dokumen .docx materi slide presentasinya. Mohon tunggu sebentar.
 
 Pemeriksaan berkas PDF dan source code telah selesai. Saat ini saya sedang mengekstrak seluruh gambar beresolusi asli dari PDF laporan Anda untuk dimasukkan ke dalam dokumen .docx materi slide. Mohon tunggu sebentar.
 
 
 4/4 steps
 Paham sekali! Untuk Seminar Hasil, slide presentasi memang tidak boleh penuh definisi/teori panjang (Bab II), melainkan harus dominan visual hasil (diagram alur, tangkapan layar aplikasi nyata, hasil uji, dan foto demo lapangan) disertai poin-poin super ringkas.
 
 Seluruh 47 gambar asli dari PDF Laporan Seminar Hasil Anda telah saya ekstrak dan susun ke dalam dokumen .docx berformat Landscape (1 halaman = 1 slide siap pakai) berikut:
 
 File DOCX Materi Slide: 
 Materi_Slide_Seminar_Hasil_SMARTSPACE_AI.docx
 Ringkasan Struktur 18 Slide di Dalam File .docx
 Setiap halaman di dalam dokumen sudah tertata per slide lengkap dengan Gambar dari PDF Laporan, Poin Ringkas untuk Ditampilkan di Slide (2–3 poin pendek), serta kotak kecil Panduan Bicara Presenter:
 
 Slide 01 — Cover Seminar Hasil: Logo POLINELA, judul lengkap SMARTSPACE AI, 4 anggota tim & pembagian tugas teknis, serta Dosen Pembimbing.
 Slide 02 — Transformasi Proses Manual ke SMARTSPACE AI: Gambar 1.1 + perbandingan ringkas Sebelum vs Sesudah (Tabel 4.1) & Tech Stack (React + Vite, Laravel 12, PostgreSQL, Gemini API).
 Slide 03 — Tahapan Hasil (RAD) & 3 Alur Reservasi Utama: Gambar 2.1 + matriks visual 3 jalur peminjaman (Ruangan Rutin Otomatis, Ruangan Event PDF + Memo, Gedung Event PDF + Memo).
 Slide 04 — Pembagian Hak Akses (Use Case Diagram): Gambar 4.1 s.d. Gambar 4.4 (Publik/Pengguna, Pengelola Gedung, Akademik, Pengelola Sistem).
 Slide 05 — Alur Login Terverifikasi & Asisten Informasi AI: Gambar 4.5 & Gambar 4.6.
 Slide 06 — Alur Reservasi (Rutin vs Event PDF) & Penerbitan Memo: Gambar 4.7, Gambar 4.8, & Gambar 4.9.
 Slide 07 — Penanganan Penggusuran Acara Kampus & Negosiasi AI Agent: Gambar 4.10, Gambar 4.11, & Gambar 4.12 (termasuk mekanisme rujuk surat lama tanpa tanda tangan basah ulang).
 Slide 08 — Alur Lapor Fasilitas, Impor Jadwal Akademik & Class Diagram (23 Kelas): Gambar 4.13, Gambar 4.14, & Gambar 4.15.
 Slide 09 — Hasil UI Publik & Asisten Informasi (Tanpa Login): Gambar 4.16 s.d. Gambar 4.19.
 Slide 10 — Hasil UI Pengguna (1/2) — Dashboard, Pengajuan & Kamera Scan PDF: Gambar 4.20 s.d. Gambar 4.22.
 Slide 11 — Hasil UI Pengguna (2/2) — Negosiasi AI, Lapor Fasilitas & Notifikasi: Gambar 4.23 s.d. Gambar 4.25.
 Slide 12 — Hasil UI Pengelola Gedung (1/2) — Verifikasi Surat & Acara Kampus: Gambar 4.26 s.d. Gambar 4.28.
 Slide 13 — Hasil UI Pengelola Gedung (2/2) — Kasus Penggusuran & Kerusakan Fasilitas: Gambar 4.29 s.d. Gambar 4.31.
 Slide 14 — Hasil UI Akademik — Upload & Pemindaian AI Jadwal Kuliah: Gambar 4.39 s.d. Gambar 4.42.
 Slide 15 — Hasil UI Pengelola Sistem (1/2) — Verifikasi Akun, Lokasi & Penugasan: Gambar 4.32 s.d. Gambar 4.35.
 Slide 16 — Hasil UI Pengelola Sistem (2/2) — Pengaturan, Audit Log AI & Laporan Utilisasi: Gambar 4.36 s.d. Gambar 4.38.
 Slide 17 — Hasil Pengujian Cutover (14/14 Skenario 100% Berhasil): Ringkasan visual Tabel 4.12.
 Slide 18 — Bukti Demo Lapangan di POLINELA & Kesimpulan Hasil: Foto Lampiran 1 (bersama Ka. Bagian Keuangan & Umum) dan Lampiran 2 (bersama Pengelola Gedung / Ibu Eci) + poin kesimpulan & saran pengembangan.
 Silakan dibuka file .docx-nya—jika ada 
 *   - memperbarui state APD kamera terkait dengan updated_by = 'ai_cctv'
 *   - bila `missing` tidak kosong -> membuat insiden "Pelanggaran APD"
 *     (sumber_data = ai_cctv) + notifikasi + riwayat
 */

require_once __DIR__ . '/_bootstrap.php';

try {
    if (api_method() !== 'POST') {
        api_method_not_allowed(['POST']);
    }

    $pdo = sigap_db();

    $camera    = api_str(api_in('camera', ''), '');
    $camNomor  = (int) api_in('camera_nomor', 0);
    $workerId  = api_str(api_in('worker_id', ''), '');
    $confidence = api_in('confidence', null);
    $label     = api_str(api_in('label', ''), '');
    $ts        = api_str(api_in('ts', ''), api_now());

    if ($camera === '' && $camNomor <= 0) {
        api_fail('camera (atau camera_nomor) wajib diisi.');
    }

    // Cocokkan ke nomor kamera
    if ($camNomor <= 0) {
        $m = null;
        if (preg_match('/(\d+)/', $camera, $m)) {
            $camNomor = (int) $m[1];
        }
    }
    if ($camNomor <= 0) {
        api_fail('Nomor kamera tidak dapat dikenali.', 422);
    }

    $kStmt = $pdo->prepare('SELECT * FROM kamera WHERE nomor = ?');
    $kStmt->execute([$camNomor]);
    $kamera = $kStmt->fetch();
    if (!$kamera) {
        api_fail('Kamera tidak terdaftar (nomor ' . $camNomor . ').', 404);
    }

    $missingIn = api_in('missing', []);
    $missing   = is_array($missingIn) ? array_values(array_intersect(['helm', 'rompi', 'sepatu'], $missingIn)) : [];

    // Dukung field 'violations' dari model YOLO (bisa berupa array atau JSON-encoded string)
    $violationsRaw = api_in('violations', null);
    $rawViolationsList = [];
    if (is_string($violationsRaw)) {
        $dec = json_decode($violationsRaw, true);
        if (is_array($dec)) {
            $rawViolationsList = $dec;
        } elseif (trim($violationsRaw) !== '') {
            $rawViolationsList = [trim($violationsRaw)];
        }
    } elseif (is_array($violationsRaw)) {
        $rawViolationsList = $violationsRaw;
    }

    // Jika missing belum terisi tapi violations ada, mapping violations YOLO ke missing APD
    if (empty($missing) && !empty($rawViolationsList)) {
        foreach ($rawViolationsList as $v) {
            $vLower = strtolower((string) $v);
            if (str_contains($vLower, 'helm') || str_contains($vLower, 'helmet')) {
                $missing[] = 'helm';
            }
            if (str_contains($vLower, 'rompi') || str_contains($vLower, 'vest')) {
                $missing[] = 'rompi';
            }
            if (str_contains($vLower, 'sepatu') || str_contains($vLower, 'boot') || str_contains($vLower, 'shoe')) {
                $missing[] = 'sepatu';
            }
        }
        $missing = array_values(array_unique($missing));
    }

    // Tangani nilai APD eksplisit jika dikirimkan oleh payload (misal: apd_helm = 0)
    if (api_in('apd_helm') !== null) {
        $apdHelm = ((int) api_in('apd_helm') > 0) ? 1 : 0;
    } else {
        $apdHelm = in_array('helm', $missing, true) ? 0 : 1;
    }

    if (api_in('apd_rompi') !== null) {
        $apdRompi = ((int) api_in('apd_rompi') > 0) ? 1 : 0;
    } else {
        $apdRompi = in_array('rompi', $missing, true) ? 0 : 1;
    }

    if (api_in('apd_sepatu') !== null) {
        $apdSepatu = ((int) api_in('apd_sepatu') > 0) ? 1 : 0;
    } else {
        $apdSepatu = in_array('sepatu', $missing, true) ? 0 : 1;
    }

    // Pastikan array missing konsisten dengan apd_*
    if ($apdHelm === 0 && !in_array('helm', $missing, true)) $missing[] = 'helm';
    if ($apdRompi === 0 && !in_array('rompi', $missing, true)) $missing[] = 'rompi';
    if ($apdSepatu === 0 && !in_array('sepatu', $missing, true)) $missing[] = 'sepatu';
    $missing = array_values(array_unique($missing));

    // Resolusi Label Deteksi: periksa label, class_name, description, keterangan, atau kelas pelanggaran aktual
    if ($label === '') {
        $label = api_str(api_in('class_name', ''), '');
    }
    if ($label === '') {
        $label = api_str(api_in('description', ''), '');
    }
    if ($label === '') {
        $label = api_str(api_in('keterangan', ''), '');
    }
    if ($label === '' && !empty($rawViolationsList)) {
        $label = implode(', ', array_map('trim', $rawViolationsList));
    }
    if ($label === '') {
        $statusIn = api_str(api_in('status', ''), '');
        if ($statusIn !== '' && in_array(strtoupper($statusIn), ['LENGKAP', 'AMAN', 'TERPASANG', 'PATUH', 'COMPLIANT'], true)) {
            $label = $statusIn;
        }
    }

    // Pastikan worker dikenal; bila tidak, pakai pekerja default kamera, lalu NULL
    $pekerjaId = $workerId !== '' ? $workerId : null;
    if ($pekerjaId !== null) {
        $wChk = $pdo->prepare('SELECT id FROM pekerja WHERE id = ?');
        $wChk->execute([$pekerjaId]);
        if (!$wChk->fetch()) {
            $pekerjaId = null; // pekerja belum terdaftar — insiden tetap dicatat
        }
    }
    if ($pekerjaId === null && $kamera['pekerja_id']) {
        $wChk = $pdo->prepare('SELECT id FROM pekerja WHERE id = ?');
        $wChk->execute([$kamera['pekerja_id']]);
        if ($wChk->fetch()) {
            $pekerjaId = $kamera['pekerja_id'];
        }
    }

    // 1. Simpan deteksi (data nyata — tidak pernah ikut di-reset)
    $stmt = $pdo->prepare(
        'INSERT INTO deteksi_cctv
            (camera_id, worker_id, apd_helm, apd_rompi, apd_sepatu, confidence, label, payload, diterima_pada)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $kamera['kode'],
        $workerId !== '' ? $workerId : null,
        $apdHelm,
        $apdRompi,
        $apdSepatu,
        $confidence !== null ? (float) $confidence : null,
        $label !== '' ? $label : null,
        json_encode(api_input(), JSON_UNESCAPED_UNICODE),
        $now = api_now(),
    ]);
    $deteksiId = (int) $pdo->lastInsertId();

    // 2. Perbarui state kamera (ditandai sebagai data AI, bukan simulasi)
    $pdo->prepare(
        'UPDATE kamera SET missing_json = ?, pekerja_id = COALESCE(?, pekerja_id),
                updated_by = ?, updated_at = NOW() WHERE nomor = ?'
    )->execute([
        json_encode($missing),
        $pekerjaId,
        'ai_cctv',
        $camNomor,
    ]);

    // 3. Bila ada pelanggaran -> buat insiden
    $result = ['deteksiId' => $deteksiId, 'kamera' => $kamera['kode'], 'insiden' => null];

    if ($missing) {
        $sumber = $kamera['kode'];
        $dup = $pdo->prepare(
            'SELECT id FROM insiden
             WHERE jenis = "Pelanggaran APD" AND sumber = ? AND sumber_data = "ai_cctv"
               AND created_at >= (NOW() - INTERVAL 60 SECOND)
             LIMIT 1'
        );
        $dup->execute([$sumber]);
        $existing = $dup->fetch();

        if ($existing) {
            $result['insiden'] = ['id' => $existing['id'], 'duplikat' => true];
        } else {
            $namaItem = [
                'helm'   => 'helm keselamatan',
                'rompi'  => 'rompi reflektif',
                'sepatu' => 'sepatu keselamatan',
            ];
            $list = array_map(fn($x) => $namaItem[$x], $missing);
            $ket  = 'Deteksi visual AI: pekerja tidak menggunakan ' . implode(', ', $list)
                  . ' di ' . $kamera['nama_tempat'] . '.'
                  . ($confidence !== null ? ' Confidence ' . round(((float) $confidence) * 100, 1) . '%.' : '');

            $newId = db_insert($pdo, 'insiden', [
                'id'          => '',
                'waktu'       => $now,
                'pekerja_id'  => $pekerjaId,
                'jenis'       => 'Pelanggaran APD',
                'prioritas'   => count($missing) > 1 ? 'Tinggi' : 'Sedang',
                'status'      => 'Baru',
                'sumber'      => $sumber,
                'keterangan'  => $ket,
                'catatan'     => '',
                'apd_helm'    => $apdHelm,
                'apd_rompi'   => $apdRompi,
                'apd_sepatu'  => $apdSepatu,
                'sumber_data' => 'ai_cctv',
            ], 'INC-', 'id');

            db_insert($pdo, 'notifikasi', [
                'id'          => '',
                'waktu'       => $now,
                'judul'       => 'Pelanggaran APD — ' . $kamera['kode'],
                'pesan'       => $ket,
                'jenis'       => 'peringatan',
                'dibaca'      => 0,
                'insiden_id'  => $newId,
                'sumber_data' => 'ai_cctv',
            ], 'NOTIF-', 'id');

            db_insert($pdo, 'riwayat', [
                'id'          => '',
                'waktu'       => $now,
                'kategori'    => 'Insiden',
                'aktivitas'   => 'Pelanggaran APD terdeteksi AI CCTV',
                'detail'      => $kamera['kode'] . ' — ' . $kamera['nama_tempat'] . ' — '
                    . implode(', ', array_map(fn($x) => 'Tanpa ' . $namaItem[$x], $missing))
                    . ($workerId ? ' — ' . $workerId : ''),
                'user'        => 'Sistem',
                'sumber_data' => 'ai_cctv',
            ], 'LOG-', 'id');

            $result['insiden'] = ['id' => $newId, 'duplikat' => false];
        }
    }

    api_ok($result, 'Hasil deteksi AI diterima.');
} catch (Throwable $e) {
    api_handle_exception($e);
}
