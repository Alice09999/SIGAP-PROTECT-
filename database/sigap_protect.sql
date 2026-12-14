-- =====================================================================
-- SIGAP PROTECT — Skema Database MySQL (XAMPP / MariaDB)
-- Database : db_sigap_protect
-- Dibuat   : PHP Native + PDO (tanpa framework)
--
-- CATATAN KOLOM `sumber_data`
--   'simulasi'  => data yang dibuat oleh tombol simulasi/demo di dashboard
--   'esp32'     => data asli yang diterima dari gelang ESP32 (MQTT/HTTP)
--   'ai_cctv'   => data asli yang diterima dari deteksi AI CCTV (YOLO)
--   'manual'    => data yang dimasukkan/diubah manual oleh pengawas K3
-- Tombol "Reset Data Simulasi" HANYA menghapus baris 'simulasi'.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `db_sigap_protect`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `db_sigap_protect`;

-- ---------------------------------------------------------------------
-- 1. PEKERJA
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `pekerja`;
CREATE TABLE `pekerja` (
  `id`            VARCHAR(20)  NOT NULL,
  `nama`          VARCHAR(100) NOT NULL,
  `divisi`        VARCHAR(60)  NOT NULL DEFAULT '-',
  `gelang_id`     VARCHAR(30)  DEFAULT NULL,
  `status`        VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
  `jam_kerja`     VARCHAR(40)  DEFAULT NULL,
  `foto`          VARCHAR(255) DEFAULT NULL,
  `sumber_data`   VARCHAR(20)  NOT NULL DEFAULT 'manual',
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pekerja_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. GELANG (perangkat ESP32-C3)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `gelang`;
CREATE TABLE `gelang` (
  `id`                  VARCHAR(30) NOT NULL,
  `pekerja_id`          VARCHAR(20) DEFAULT NULL,
  `status`              VARCHAR(20) NOT NULL DEFAULT 'Tidak Aktif',
  `jam_kerja`           VARCHAR(40) DEFAULT NULL,
  `battery`             INT         NOT NULL DEFAULT 95,
  `aktivitas_terakhir`  VARCHAR(30) DEFAULT NULL,
  `last_heartbeat`      DATETIME    DEFAULT NULL,
  `sumber_data`         VARCHAR(20) NOT NULL DEFAULT 'manual',
  `created_at`          DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gelang_pekerja` (`pekerja_id`),
  CONSTRAINT `fk_gelang_pekerja` FOREIGN KEY (`pekerja_id`)
    REFERENCES `pekerja` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. INSIDEN
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `insiden`;
CREATE TABLE `insiden` (
  `id`           VARCHAR(20)  NOT NULL,
  `waktu`        VARCHAR(30)  NOT NULL,
  `pekerja_id`   VARCHAR(20)  DEFAULT NULL,
  `jenis`        VARCHAR(40)  NOT NULL,
  `prioritas`    VARCHAR(20)  NOT NULL DEFAULT 'Sedang',
  `status`       VARCHAR(30)  NOT NULL DEFAULT 'Baru',
  `sumber`       VARCHAR(40)  NOT NULL DEFAULT '-',
  `keterangan`   TEXT,
  `catatan`      TEXT,
  `apd_helm`     TINYINT(1)   NOT NULL DEFAULT 1,
  `apd_rompi`    TINYINT(1)   NOT NULL DEFAULT 1,
  `apd_sepatu`   TINYINT(1)   NOT NULL DEFAULT 1,
  `sumber_data`  VARCHAR(20)  NOT NULL DEFAULT 'simulasi',
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_insiden_jenis` (`jenis`),
  KEY `idx_insiden_status` (`status`),
  KEY `idx_insiden_pekerja` (`pekerja_id`),
  KEY `idx_insiden_created` (`created_at`),
  CONSTRAINT `fk_insiden_pekerja` FOREIGN KEY (`pekerja_id`)
    REFERENCES `pekerja` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. RIWAYAT (log audit)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `riwayat`;
CREATE TABLE `riwayat` (
  `id`           VARCHAR(20)  NOT NULL,
  `waktu`        VARCHAR(30)  NOT NULL,
  `kategori`     VARCHAR(40)  NOT NULL,
  `aktivitas`    VARCHAR(255) NOT NULL,
  `detail`       TEXT,
  `user`         VARCHAR(100) NOT NULL DEFAULT 'Sistem',
  `sumber_data`  VARCHAR(20)  NOT NULL DEFAULT 'simulasi',
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_riwayat_kategori` (`kategori`),
  KEY `idx_riwayat_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. NOTIFIKASI
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `notifikasi`;
CREATE TABLE `notifikasi` (
  `id`           VARCHAR(20)  NOT NULL,
  `waktu`        VARCHAR(30)  NOT NULL,
  `judul`        VARCHAR(150) NOT NULL,
  `pesan`        VARCHAR(255) DEFAULT NULL,
  `jenis`        VARCHAR(20)  NOT NULL DEFAULT 'info',
  `dibaca`       TINYINT(1)   NOT NULL DEFAULT 0,
  `insiden_id`   VARCHAR(20)  DEFAULT NULL,
  `sumber_data`  VARCHAR(20)  NOT NULL DEFAULT 'simulasi',
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_dibaca` (`dibaca`),
  KEY `idx_notif_created` (`created_at`),
  CONSTRAINT `fk_notif_insiden` FOREIGN KEY (`insiden_id`)
    REFERENCES `insiden` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 6. PENGATURAN (baris tunggal, id = 1)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `pengaturan`;
CREATE TABLE `pengaturan` (
  `id`               INT NOT NULL DEFAULT 1,
  `nama_pengawas`    VARCHAR(100) NOT NULL DEFAULT '',
  `jabatan`          VARCHAR(100) NOT NULL DEFAULT '',
  `email`            VARCHAR(120) NOT NULL DEFAULT '',
  `nama_perusahaan`  VARCHAR(120) NOT NULL DEFAULT '',
  `lokasi_proyek`    VARCHAR(150) NOT NULL DEFAULT '',
  `mode_demo`        TINYINT(1)   NOT NULL DEFAULT 1,
  `animasi`          TINYINT(1)   NOT NULL DEFAULT 1,
  `suara`            TINYINT(1)   NOT NULL DEFAULT 0,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 7. KAMERA CCTV (state APD per kamera)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `kamera`;
CREATE TABLE `kamera` (
  `nomor`         INT         NOT NULL,
  `kode`          VARCHAR(10) NOT NULL,
  `nama_tempat`   VARCHAR(120) NOT NULL,
  `lokasi_detail` VARCHAR(200) NOT NULL DEFAULT '',
  `area_code`     VARCHAR(60)  NOT NULL DEFAULT '',
  `subtext`       VARCHAR(200) NOT NULL DEFAULT '',
  `ai_engine`     VARCHAR(120) NOT NULL DEFAULT '',
  `pekerja_id`    VARCHAR(20)  DEFAULT NULL,
  `missing_json`  JSON         DEFAULT NULL,
  `verified`      VARCHAR(10)  NOT NULL DEFAULT 'pasti',
  `updated_by`    VARCHAR(20)  NOT NULL DEFAULT 'simulasi',
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`nomor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 8. TELEMETRI — data ASLI dari gelang ESP32 (MQTT / HTTP ingest)
--    Tidak pernah dihapus oleh tombol Reset Simulasi.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `telemetri`;
CREATE TABLE `telemetri` (
  `id`           BIGINT       NOT NULL AUTO_INCREMENT,
  `device_id`    VARCHAR(30)  NOT NULL,
  `gelang_id`    VARCHAR(30)  DEFAULT NULL,
  `topic`        VARCHAR(150) DEFAULT NULL,
  `event_type`   VARCHAR(40)  NOT NULL DEFAULT 'heartbeat',
  `akselerasi_x` DOUBLE       DEFAULT NULL,
  `akselerasi_y` DOUBLE       DEFAULT NULL,
  `akselerasi_z` DOUBLE       DEFAULT NULL,
  `g_force`      DOUBLE       DEFAULT NULL,
  `battery`      INT          DEFAULT NULL,
  `payload`      JSON         DEFAULT NULL,
  `diterima_pada` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tel_device` (`device_id`),
  KEY `idx_tel_event` (`event_type`),
  KEY `idx_tel_waktu` (`diterima_pada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 9. DETEKSI CCTV (hasil AI YOLO) — data ASLI, tidak ikut di-reset.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `deteksi_cctv`;
CREATE TABLE `deteksi_cctv` (
  `id`            BIGINT       NOT NULL AUTO_INCREMENT,
  `camera_id`     VARCHAR(10)  NOT NULL,
  `worker_id`     VARCHAR(20)  DEFAULT NULL,
  `apd_helm`      TINYINT(1)   NOT NULL DEFAULT 1,
  `apd_rompi`     TINYINT(1)   NOT NULL DEFAULT 1,
  `apd_sepatu`    TINYINT(1)   NOT NULL DEFAULT 1,
  `confidence`    DOUBLE       DEFAULT NULL,
  `label`         VARCHAR(120) DEFAULT NULL,
  `payload`       JSON         DEFAULT NULL,
  `diterima_pada` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_det_camera` (`camera_id`),
  KEY `idx_det_waktu` (`diterima_pada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 10. PERINTAH GETAR — antrean perintah motor getar V919 ke gelang
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `perintah_getar`;
CREATE TABLE `perintah_getar` (
  `id`           BIGINT       NOT NULL AUTO_INCREMENT,
  `gelang_id`    VARCHAR(30)  NOT NULL,
  `pola`         VARCHAR(120) NOT NULL DEFAULT '5 Detik Hidup — 5 Detik Mati (Berulang)',
  `keterangan`   VARCHAR(255) DEFAULT NULL,
  `status`       VARCHAR(20)  NOT NULL DEFAULT 'pending',
  `sumber_data`  VARCHAR(20)  NOT NULL DEFAULT 'simulasi',
  `dibuat_pada`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikirim_pada` DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pg_gelang` (`gelang_id`),
  KEY `idx_pg_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- DATA AWAL (konfigurasi, bukan data kejadian)
-- =====================================================================

-- Baris pengaturan tunggal (profil pengawas K3)
INSERT INTO `pengaturan`
  (`id`, `nama_pengawas`, `jabatan`, `email`, `nama_perusahaan`, `lokasi_proyek`, `mode_demo`, `animasi`, `suara`)
VALUES
  (1, 'Budi Santoso', 'Pengawas K3', 'budi.santoso@perusahaan.com',
   'PT Industri Maju Bersama', 'Kawasan Industri Surabaya', 1, 1, 0);

-- 4 kamera CCTV (state awal meniru konfigurasi frontend cctv-manager.js)
INSERT INTO `kamera`
  (`nomor`, `kode`, `nama_tempat`, `lokasi_detail`, `area_code`, `subtext`, `ai_engine`, `pekerja_id`, `missing_json`, `verified`, `updated_by`)
VALUES
  (1, 'CAM-01', 'Area Konstruksi Barat', 'Proyek Gedung A (Area Bekisting & Pengecoran Lantai 3)',
   'Sektor B2', 'Pemantauan bekisting, struktur scaffolding & pengecoran',
   'YOLOv8 APD Classifier (Stream 01)', 'WRK-001', '[]', 'pasti', 'simulasi'),
  (2, 'CAM-02', 'Area Fabrikasi & Pengelasan', 'Workshop Logam & Perakitan Rangka Baja',
   'Sektor C1', 'Pengawasan APD welder, pelindung mata & rompi tahan api',
   'YOLOv8 APD Classifier (Stream 02)', 'WRK-002', '["rompi"]', 'pasti', 'simulasi'),
  (3, 'CAM-03', 'Area Struktur Tinggi & Perancah', 'Tower Crane & Scaffolding Zona Luar',
   'Sektor A3', 'Deteksi ketinggian, body harness & APD jatuh perancah',
   'YOLOv8 APD Classifier (Stream 03)', 'WRK-003', '[]', 'pasti', 'simulasi'),
  (4, 'CAM-04', 'Gerbang Masuk & Pos APD', 'Checkpoint Pos K3 & Pintu Masuk Utama Proyek',
   'Sektor Gate 1', 'Screening awal kepatuhan APD pekerja sebelum memasuki area konstruksi',
   'YOLOv8 APD Classifier (Stream 04)', 'WRK-005', '[]', 'pasti', 'simulasi');
