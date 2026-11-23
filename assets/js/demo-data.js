// demo-data.js — Data simulasi SIGAP PROTECT
// Semua data adalah simulasi untuk keperluan demonstrasi

window.SIGAP_DEFAULT_DATA = {
  pekerja: [
    { id: "WRK-001", nama: "Aditya Pratama", divisi: "Konstruksi", gelang: "PROTECT-001", status: "Aktif", foto: null },
    { id: "WRK-002", nama: "Udin Wahyudi", divisi: "Produksi", gelang: "PROTECT-002", status: "Aktif", foto: null },
    { id: "WRK-003", nama: "Rizky Mahendra", divisi: "Maintenance", gelang: "PROTECT-003", status: "Aktif", foto: null },
    { id: "WRK-004", nama: "Dinda Maharani", divisi: "Gudang", gelang: "PROTECT-004", status: "Tidak Aktif", foto: null },
    { id: "WRK-005", nama: "Fajar Ramadhan", divisi: "Teknik", gelang: "PROTECT-005", status: "Aktif", foto: null }
  ],
  gelang: [
    { id: "PROTECT-001", pekerja: "WRK-001", status: "Aktif", aktivitasTerakhir: "2026-11-15 14:30", battery: 85 },
    { id: "PROTECT-002", pekerja: "WRK-002", status: "Aktif", aktivitasTerakhir: "2026-11-15 14:28", battery: 72 },
    { id: "PROTECT-003", pekerja: "WRK-003", status: "Aktif", aktivitasTerakhir: "2026-11-15 13:55", battery: 31 },
    { id: "PROTECT-004", pekerja: "WRK-004", status: "Tidak Aktif", aktivitasTerakhir: "2026-11-15 10:00", battery: 90 },
    { id: "PROTECT-005", pekerja: "WRK-005", status: "Aktif", aktivitasTerakhir: "2026-11-15 14:35", battery: 60 }
  ],
  insiden: [
    {
      id: "INC-001", waktu: "2026-11-15 09:15", pekerjaId: "WRK-002", jenis: "Pelanggaran APD",
      prioritas: "Tinggi", status: "Selesai", sumber: "CCTV-01",
      keterangan: "Pekerja tidak menggunakan helm keselamatan di area konstruksi.",
      catatan: "Pekerja telah diperingatkan dan melengkapi APD.", apd: { helm: false, rompi: true, sepatu: true }
    },
    {
      id: "INC-002", waktu: "2026-11-15 10:42", pekerjaId: "WRK-003", jenis: "Dugaan Jatuh",
      prioritas: "Kritis", status: "Selesai", sumber: "PROTECT-003",
      keterangan: "Sensor gelang mendeteksi pola gerakan menyerupai jatuh.",
      catatan: "Pekerja dikonfirmasi aman, perangkat terpicu oleh gerakan tiba-tiba.", apd: { helm: true, rompi: true, sepatu: true }
    },
    {
      id: "INC-003", waktu: "2026-11-15 11:30", pekerjaId: "WRK-001", jenis: "Pelanggaran APD",
      prioritas: "Sedang", status: "Diproses", sumber: "CCTV-02",
      keterangan: "Rompi keselamatan tidak digunakan di area produksi.",
      catatan: "", apd: { helm: true, rompi: false, sepatu: true }
    },
    {
      id: "INC-004", waktu: "2026-11-15 13:20", pekerjaId: "WRK-005", jenis: "SOS",
      prioritas: "Kritis", status: "Perlu Verifikasi", sumber: "PROTECT-005",
      keterangan: "Tombol SOS ditekan oleh pekerja di area teknik.",
      catatan: "", apd: { helm: true, rompi: true, sepatu: true }
    }
  ],
  riwayat: [
    { id: "LOG-001", waktu: "2026-11-15 08:00", kategori: "Sistem", aktivitas: "Sistem SIGAP PROTECT dimulai", detail: "Server lokal aktif", user: "Sistem" },
    { id: "LOG-002", waktu: "2026-11-15 08:05", kategori: "Gelang", aktivitas: "Gelang terhubung: PROTECT-001", detail: "Pekerja: Aditya Pratama", user: "Sistem" },
    { id: "LOG-003", waktu: "2026-11-15 08:07", kategori: "Gelang", aktivitas: "Gelang terhubung: PROTECT-002", detail: "Pekerja: Nadia Putri", user: "Sistem" },
    { id: "LOG-004", waktu: "2026-11-15 08:10", kategori: "Gelang", aktivitas: "Gelang terhubung: PROTECT-003", detail: "Pekerja: Rizky Mahendra", user: "Sistem" },
    { id: "LOG-005", waktu: "2026-11-15 08:12", kategori: "Gelang", aktivitas: "Gelang terhubung: PROTECT-005", detail: "Pekerja: Fajar Ramadhan", user: "Sistem" },
    { id: "LOG-006", waktu: "2026-11-15 09:15", kategori: "Insiden", aktivitas: "Pelanggaran APD terdeteksi (Simulasi)", detail: "CCTV-01 — Nadia Putri — Helm tidak digunakan", user: "Sistem" },
    { id: "LOG-007", waktu: "2026-11-15 10:42", kategori: "Insiden", aktivitas: "Dugaan Jatuh terdeteksi (Simulasi)", detail: "PROTECT-003 — Rizky Mahendra", user: "Sistem" },
    { id: "LOG-008", waktu: "2026-11-15 11:00", kategori: "Insiden", aktivitas: "Insiden INC-002 diselesaikan", detail: "Pekerja dikonfirmasi aman", user: "Pengawas K3" },
    { id: "LOG-009", waktu: "2026-11-15 11:30", kategori: "Insiden", aktivitas: "Pelanggaran APD terdeteksi (Simulasi)", detail: "CCTV-02 — Aditya Pratama — Rompi tidak digunakan", user: "Sistem" },
    { id: "LOG-010", waktu: "2026-11-15 13:20", kategori: "Insiden", aktivitas: "SOS terdeteksi (Simulasi)", detail: "PROTECT-005 — Fajar Ramadhan", user: "Sistem" }
  ],
  grafikInsiden: [
    { label: "Sen", pelanggaran: 2, jatuh: 1, sos: 0 },
    { label: "Sel", pelanggaran: 1, jatuh: 0, sos: 1 },
    { label: "Rab", pelanggaran: 3, jatuh: 2, sos: 0 },
    { label: "Kam", pelanggaran: 0, jatuh: 1, sos: 0 },
    { label: "Jum", pelanggaran: 2, jatuh: 0, sos: 1 },
    { label: "Sab", pelanggaran: 1, jatuh: 1, sos: 0 },
    { label: "Min", pelanggaran: 2, jatuh: 1, sos: 1 }
  ],
  notifikasi: [
    { id: "NOTIF-001", waktu: "2026-11-15 13:20", judul: "SOS — Fajar Ramadhan", pesan: "Tombol SOS ditekan di area teknik", jenis: "kritis", dibaca: false, insidenId: "INC-004" },
    { id: "NOTIF-002", waktu: "2026-11-15 11:30", judul: "Pelanggaran APD", pesan: "Aditya Pratama — Rompi tidak digunakan", jenis: "peringatan", dibaca: false, insidenId: "INC-003" },
    { id: "NOTIF-003", waktu: "2026-11-15 10:42", judul: "Dugaan Jatuh", pesan: "Rizky Mahendra — Pola jatuh terdeteksi", jenis: "kritis", dibaca: true, insidenId: "INC-002" }
  ],
  pengaturan: {
    namaPengawas: "Budi Santoso",
    jabatan: "Pengawas K3",
    email: "budi.santoso@perusahaan.com",
    namaPerusahaan: "PT Industri Maju Bersama",
    lokasiProyek: "Kawasan Industri Surabaya",
    modeDemo: true,
    animasi: true,
    suara: false
  },
  koneksi: {
    database: "Belum Terhubung",
    mqtt: "Belum Terhubung",
    cctvAI: "Simulasi",
    gelangESP32: "Simulasi"
  }
};
