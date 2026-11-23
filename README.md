# SIGAP PROTECT

**Sistem Identifikasi Gerakan dan APD Pekerja Berbasis AIoT dengan Deteksi Pelanggaran APD, Dugaan Jatuh, dan Peringatan Getar Personal**

> Proyek Demonstrasi Kompetisi **GEMATIK VI 2026 — Kategori Piranti Cerdas (Smart Device)**

---

## 1. Ringkasan Proyek

SIGAP PROTECT adalah dashboard monitoring keselamatan pekerja industri modern dan minimalis yang menggabungkan konsep:
- **CCTV & AI Vision (YOLO)** untuk pemantauan penggunaan Alat Pelindung Diri (APD: Helm, Rompi, Sepatu).
- **Gelang Pintar ESP32-C3 SuperMini** dengan sensor gerak **GY-521 (IMU)** untuk mendeteksi dugaan jatuh dan darurat SOS.
- **Motor Getar V919** pada gelang untuk memberikan peringatan getar personal langsung ke pekerja saat terdeteksi pelanggaran.
- **Dashboard Pengawas K3** berbasis web modern untuk monitoring terpusat dan penanganan insiden cepat.

> **Catatan Status Saat Ini:**
> Dashboard ini dirancang sebagai **prototipe interaktif dengan data simulasi (Demo Mode)** untuk kebutuhan demonstrasi dan perekaman video lomba GEMATIK VI 2026. Aplikasi ini **tidak memerlukan database (MySQL)** dan berjalan murni menggunakan PHP Native, HTML5, CSS3, dan Vanilla JavaScript dengan penyimpanan state di browser (`localStorage`).

---

## 2. Struktur Direktori Proyek

```
sigap-protect/
├── index.php                 # Entry point (otomatis mengarahkan ke dashboard)
├── README.md                 # Dokumentasi panduan lengkap
├── pages/                    # Halaman-halaman antarmuka
│   ├── dashboard.php         # Dashboard utama (Statistik, Grafik, Status, Aktivitas)
│   ├── pekerja.php           # Kelola data pekerja & penugasan gelang
│   ├── gelang.php            # Monitoring gelang ESP32-C3 & uji simulasi getar
│   ├── cctv.php              # Pemantauan CCTV, verifikasi APD, & deteksi visual
│   ├── insiden.php           # Tabel peringatan, kelola status, & catatan K3
│   ├── riwayat.php           # Audit log aktivitas sistem & ekspor CSV
│   └── pengaturan.php        # Profil pengawas, preferensi, & status integrasi
├── includes/                 # Komponen modular reusable
│   ├── header.php            # HTML head, font Inter, CDN CSS & Lucide Icons
│   ├── sidebar.php           # Navigasi kiri dapat diperkecil/diperluas
│   ├── topbar.php            # Jam real-time, badge demo, notifikasi, profil
│   └── footer.php            # Floating demo panel, presentation bar, scripts
├── assets/
│   ├── css/
│   │   ├── style.css         # Tema utama: Oranye (#F97316), Putih, & Krem (#FFF9F3)
│   │   └── responsive.css    # Penyesuaian layout Laptop, Tablet, & Smartphone
│   ├── js/
│   │   ├── demo-data.js      # Dataset awal deterministik (5 pekerja, 5 gelang, insiden)
│   │   ├── demo-state.js     # State management berbasis localStorage
│   │   ├── simulator.js      # Engine simulasi insiden (APD, Jatuh, SOS, Getar, Offline)
│   │   ├── charts.js         # Konfigurasi visualisasi Chart.js
│   │   └── app.js            # Inisialisasi aplikasi, navigasi presentasi, notifikasi
│   └── images/               # Aset gambar / ikon pendukung
└── data/
    └── default-data.json     # Cadangan dataset simulasi format JSON
```

---

## 3. Persyaratan Sistem & Lingkungan

- **Sistem Operasi:** Windows 10 / 11 (atau OS lain yang mendukung XAMPP).
- **Web Server:** XAMPP (Apache).
- **Versi PHP:** PHP 7.4, PHP 8.0, PHP 8.1, atau PHP 8.2+.
- **Database:** **TIDAK MEMERLUKAN DATABASE**. MySQL tidak perlu dinyalakan.
- **Koneksi Internet:** Diperlukan saat pertama kali memuat CDN Lucide Icons dan Chart.js.

---

## 4. Cara Menjalankan di XAMPP

1. **Pastikan XAMPP Terpasang:**
   Jika belum memiliki XAMPP, unduh dari [apachefriends.org](https://www.apachefriends.org/) dan pasang di direktori default (`C:\xampp`).

2. **Salin Folder Proyek:**
   Pastikan folder proyek berada di direktori `htdocs`:
   ```
   C:\xampp\htdocs\sigap-protect
   ```

3. **Jalankan Apache:**
   - Buka aplikasi **XAMPP Control Panel**.
   - Pada baris **Apache**, klik tombol **Start**.
   - Pastikan indikator Apache berubah warna menjadi hijau (Port 80 / 443).
   - *(MySQL tidak perlu dijalankan)*.

4. **Buka di Web Browser:**
   Buka Google Chrome, Microsoft Edge, atau Firefox, lalu akses alamat:
   ```
   http://localhost/sigap-protect/
   ```
   Aplikasi akan otomatis mengarahkan ke halaman Dashboard utama:
   `http://localhost/sigap-protect/pages/dashboard.php`

---

## 5. Fitur Utama & Panduan Penggunaan

### A. Dashboard Utama (`pages/dashboard.php`)
- **4 Kartu Statistik:** Total Pekerja, Gelang Aktif, Pelanggaran APD, dan Dugaan Jatuh (dengan animasi counter).
- **Grafik Insiden 7 Hari:** Menggunakan Chart.js dengan tema warna oranye & netral.
- **Status Gelang ESP32-C3:** Indikator visual real-time koneksi perangkat.
- **Aktivitas Terbaru:** Log kejadian sistem yang diperbarui otomatis saat simulasi dijalankan.
- **Insiden Aktif:** Daftar cepat insiden yang membutuhkan perhatian pengawas.

### B. Data Pekerja (`pages/pekerja.php`)
- Menampilkan data pekerja fiktif demonstrasi (Aditya Pratama, Nadia Putri, Rizky Mahendra, Dinda Maharani, Fajar Ramadhan).
- **Pencarian & Filter:** Cari berdasarkan nama, ID, gelang, atau divisi.
- **Tambah Pekerja Baru:** Modal interaktif untuk menambah data simulasi baru.
- **Edit & Detail:** Periksa penugasan gelang dan riwayat insiden masing-masing pekerja.
- **Hapus Pekerja:** Dilengkapi modal konfirmasi keamanan.

### C. Monitoring Gelang ESP32-C3 (`pages/gelang.php`)
- Menampilkan kartu perangkat smartband (PROTECT-001 s/d PROTECT-005).
- Indikator status disederhanakan: **Hijau (Aktif)** dan **Abu-abu (Tidak Aktif)**.
- Desain kartu minimalis berfokus pada ID gelang, nama pekerja yang ditugaskan, dan tombol aksi.
- **Simulasi Tes Getar:**
  1. Klik tombol **Tes Getar** pada salah satu gelang.
  2. Pola getaran tertanam langsung di firmware perangkat: **5 Detik Hidup — 5 Detik Mati (Berulang)**.
  3. Klik **Simulasikan Getaran**.
  4. Kartu gelang akan bergetar visual (animasi CSS), muncul toast notifikasi, dan aktivitas dicatat ke riwayat.

### D. CCTV & Deteksi APD (`pages/cctv.php`)
- **Tampilan Kamera (16:9):** Feed preview kamera area konstruksi dengan overlay bounding box simulasi.
- **Status Kelengkapan APD:** Helm, Rompi, Sepatu Keselamatan.
- **Simulasi Pelanggaran APD:**
  1. Klik tombol **Simulasikan Pelanggaran APD**.
  2. Pilih pekerja yang tertangkap kamera dan jenis kelengkapan yang dilepas (misal: Tanpa Helm).
  3. Pilih verifikasi identitas (**Terverifikasi** atau **Belum Pasti**).
  4. Klik **Terapkan Simulasi**.
  5. Bounding box merah deteksi simulasi muncul di atas preview CCTV, status APD berubah tidak aman, notifikasi terpicu, dan insiden tercatat ke dashboard.
  6. Jika identitas terverifikasi pasti, tombol **Kirim Peringatan Getar ke Gelang** dapat ditekan untuk mensimulasikan peringatan getar personal.

### E. Peringatan & Insiden (`pages/insiden.php`)
- Tabel kejadian darurat dengan filter jenis (Pelanggaran APD, Dugaan Jatuh, SOS, Perangkat Offline) dan filter status.
- Modal penanganan insiden untuk mengubah status (*Baru*, *Perlu Verifikasi*, *Diproses*, *Selesai*, *Alarm Palsu*) dan menambahkan catatan pengawas K3.
- Terhubung otomatis dengan navigasi notifikasi lonceng pada topbar.

### F. Riwayat Aktivitas (`pages/riwayat.php`)
- Log audit terpusat untuk semua aktivitas sistem dan simulasi.
- Fitur pencarian kata kunci dan filter kategori log.
- Tombol **Unduh CSV** untuk mengekspor data riwayat ke file spreadsheet secara instan.

### G. Pengaturan (`pages/pengaturan.php`)
- Pengelolaan profil pengawas K3 (Nama, Jabatan, Email, Perusahaan, Lokasi).
- Tampilan status arsitektur sistem (Database: Belum Terhubung, MQTT: Belum Terhubung, CCTV AI: Simulasi, Gelang: Simulasi).
- Tombol **Reset Seluruh Data Demo** untuk mengembalikan seluruh data ke kondisi awal deterministik.

---

## 6. Panel Simulasi Cepat (Demo Floating Bar)

Di setiap halaman, Anda dapat menekan tombol **Simulasi** pada topbar untuk memunculkan floating panel dengan tombol pemicu cepat:
1. **Pelanggaran APD:** Menghasilkan insiden pelanggaran helm/rompi acak.
2. **Dugaan Jatuh:** Menghasilkan insiden kritis pola jatuh dari sensor gerak gelang.
3. **SOS:** Menghasilkan alarm darurat tombol SOS dari pekerja.
4. **Tes Getar:** Menjalankan visualisasi motor getar pada gelang aktif.
5. **Gelang Offline:** Mengubah status salah satu gelang menjadi tidak aktif.
6. **Reset Demo:** Mengembalikan seluruh data simulasi ke kondisi mula-mula.

---

## 7. Panduan Alur Rekaman Video Demonstrasi (GEMATIK VI 2026)

Dashboard telah dilengkapi fitur **Mode Presentasi Video** khusus untuk mempermudah pengambilan video presentasi lomba:

1. Klik tombol **Mode Presentasi** pada pojok kanan atas Dashboard.
2. Toolbar rekaman melayang akan muncul di bawah layar: `REC / DEMO [Langkah X/8]`.
3. Gunakan tombol **Next »** dan **« Prev** untuk mengikuti skenario demo secara terstruktur:
   - **Langkah 1/8:** Memperlihatkan ringkasan metrik keselamatan di **Dashboard Utama**.
   - **Langkah 2/8:** Memperlihatkan daftar penugasan di **Monitoring Pekerja**.
   - **Langkah 3/8:** Memperlihatkan status konektivitas di **Monitoring Gelang ESP32**.
   - **Langkah 4/8:** Memperlihatkan pengawasan visual normal di **CCTV & APD**.
   - **Langkah 5/8:** Menjalankan **Simulasi Pelanggaran APD** (menunjukkan bounding box deteksi simulasi dan perubahan indikator APD).
   - **Langkah 6/8:** Menjalankan **Simulasi Peringatan Getar Personal** ke gelang pekerja terkait.
   - **Langkah 7/8:** Membuka **Pengelolaan Insiden** untuk menunjukkan proses verifikasi dan penyelesaian status insiden oleh pengawas.
   - **Langkah 8/8:** Membuka **Riwayat Audit Aktivitas** dan mengunduh laporan CSV sebagai bukti tindak lanjut K3.

---

## 8. Arsitektur Pengembangan Lanjutan (Integrasi Nyata)

Lapisan data aplikasi telah diabstraksikan di `demo-state.js` sehingga saat perangkat fisik dan AI siap diintegrasikan:
1. **Database MySQL:** Ganti fungsi `SIGAPState` dengan panggilan AJAX/Fetch ke endpoint API PHP (`/api/pekerja.php`, `/api/insiden.php`).
2. **Broker MQTT:** Hubungkan dashboard ke broker MQTT (seperti Mosquitto atau HiveMQ) via WebSocket (`mqtt.js`) pada topik `sigap/band/+/fall` dan `sigap/band/+/vibrate`.
3. **ESP32-C3 & GY-521:** Firmware ESP32 mempublikasikan data akselerasi IMU ke MQTT saat threshold akselerasi jatuh bebas terpenuhi.
4. **CCTV YOLO:** Backend Python (YOLOv8) memproses video stream RTSP dan mengirim payload deteksi ketidaklengkapan APD ke server dashboard.

---

**SIGAP PROTECT — Keselamatan Pekerja Berbasis Kecerdasan Buatan dan IoT.**
*Dikembangkan untuk GEMATIK VI 2026 — Piranti Cerdas (Smart Device).*
