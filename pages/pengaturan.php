<?php
$page = 'pengaturan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content" id="main-content">
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<div class="page-content page-enter">

  <!-- Page Header -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Pengaturan</h2>
      <p class="page-sub">Profil pengawas K3 &amp; status integrasi sistem</p>
    </div>
    <div class="page-header-right">
      <button class="btn btn-danger" onclick="confirmResetDemo()">
        <i data-lucide="rotate-ccw"></i> Reset Data Simulasi
      </button>
    </div>
  </div>

  <!-- Profil Pengawas K3 -->
  <div class="card" style="margin-bottom:20px;padding:20px">
    <div class="card-header" style="margin-bottom:14px">
      <div>
        <div class="card-title">Profil Pengawas K3</div>
        <div class="card-sub">Identitas pengawas yang tampil pada topbar dan laporan</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:16px">
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" class="form-control" id="set-nama-pengawas" placeholder="Nama pengawas K3">
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Jabatan</label>
        <input type="text" class="form-control" id="set-jabatan" placeholder="Contoh: Pengawas K3">
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" id="set-email" placeholder="nama@perusahaan.com">
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Nama Perusahaan</label>
        <input type="text" class="form-control" id="set-perusahaan" placeholder="PT ...">
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Lokasi Proyek</label>
        <input type="text" class="form-control" id="set-lokasi" placeholder="Kawasan / Lokasi Proyek">
      </div>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:16px;gap:12px;flex-wrap:wrap">
      <div id="status-simpan-pengaturan" style="font-size:12px;color:var(--text-muted)"></div>
      <button type="button" class="btn btn-primary" onclick="simpanPengaturan()">
        <i data-lucide="save"></i> Simpan Pengaturan
      </button>
    </div>
  </div>

  <!-- Status Integrasi Sistem -->
  <div class="card" style="margin-bottom:20px;padding:20px">
    <div class="card-header" style="margin-bottom:14px">
      <div>
        <div class="card-title">Status Integrasi Sistem</div>
        <div class="card-sub">Status nyata koneksi database, broker MQTT, deteksi AI CCTV, dan gelang ESP32</div>
      </div>
      <button type="button" class="btn btn-secondary btn-sm" onclick="muatStatusIntegrasi()">
        <i data-lucide="refresh-cw"></i> Perbarui Status
      </button>
    </div>

    <div id="integrasi-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:12px">
      <div class="card" style="padding:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
          <span style="font-size:13px;font-weight:700;color:var(--text)">Database MySQL</span>
          <span class="badge" id="integrasi-db-badge" style="font-size:10px">Memeriksa...</span>
        </div>
        <div style="font-size:11.5px;color:var(--text-muted)" id="integrasi-db-detail">—</div>
      </div>

      <div class="card" style="padding:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
          <span style="font-size:13px;font-weight:700;color:var(--text)">MQTT Broker</span>
          <span class="badge" id="integrasi-mqtt-badge" style="font-size:10px">Memeriksa...</span>
        </div>
        <div style="font-size:11.5px;color:var(--text-muted)" id="integrasi-mqtt-detail">—</div>
      </div>

      <div class="card" style="padding:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
          <span style="font-size:13px;font-weight:700;color:var(--text)">CCTV AI (YOLO)</span>
          <span class="badge" id="integrasi-cctv-badge" style="font-size:10px">Memeriksa...</span>
        </div>
        <div style="font-size:11.5px;color:var(--text-muted)" id="integrasi-cctv-detail">—</div>
      </div>

      <div class="card" style="padding:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
          <span style="font-size:13px;font-weight:700;color:var(--text)">Gelang ESP32</span>
          <span class="badge" id="integrasi-gelang-badge" style="font-size:10px">Memeriksa...</span>
        </div>
        <div style="font-size:11.5px;color:var(--text-muted)" id="integrasi-gelang-detail">—</div>
      </div>
    </div>

    <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:10px 12px;margin-top:14px;font-size:11.5px;color:var(--text-muted)">
      Status di atas dihitung dari kondisi nyata sistem (koneksi PDO, port broker, dan jumlah data yang benar-benar diterima),
      bukan status hard-coded. Jalur HTTP API tetap berfungsi walau broker MQTT belum aktif.
    </div>
  </div>

  <!-- Reset Data Simulasi -->
  <div class="card" style="padding:20px">
    <div class="card-header" style="margin-bottom:10px">
      <div>
        <div class="card-title">Reset Data Simulasi</div>
        <div class="card-sub">Menghapus hanya data yang dibuat oleh panel simulasi/demo</div>
      </div>
      <button type="button" class="btn btn-danger btn-sm" onclick="confirmResetDemo()">
        <i data-lucide="rotate-ccw"></i> Reset Data Simulasi
      </button>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:12px;font-size:12px">
      <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:10px 12px">
        <div style="font-weight:700;color:var(--text);margin-bottom:4px">Ikut dihapus</div>
        <div style="color:var(--text-muted);line-height:1.5">
          Insiden, riwayat, notifikasi, dan perintah getar yang berlabel <b>simulasi</b>, serta state APD kamera hasil simulasi.
        </div>
      </div>
      <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:10px 12px">
        <div style="font-weight:700;color:var(--text);margin-bottom:4px">Tidak disentuh</div>
        <div style="color:var(--text-muted);line-height:1.5">
          Telemetri gelang ESP32, deteksi AI CCTV, data pekerja &amp; gelang, serta riwayat kejadian nyata dan data manual pengawas.
        </div>
      </div>
    </div>
  </div>

</div><!-- /page-content -->
</div><!-- /main-content -->

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Halaman Pengaturan — logika runtime
const SET_IDS = {
  namaPengawas: 'set-nama-pengawas',
  jabatan: 'set-jabatan',
  email: 'set-email',
  namaPerusahaan: 'set-perusahaan',
  lokasiProyek: 'set-lokasi'
};

function isiFormPengaturan() {
  const pref = SIGAPState.getPengaturan();
  if (!pref) return;
  Object.keys(SET_IDS).forEach(function(key) {
    const el = document.getElementById(SET_IDS[key]);
    if (el && pref[key] !== undefined && pref[key] !== null) {
      el.value = pref[key];
    }
  });
}

function simpanPengaturan() {
  const data = {};
  Object.keys(SET_IDS).forEach(function(key) {
    const el = document.getElementById(SET_IDS[key]);
    if (el) data[key] = el.value.trim();
  });

  if (!data.namaPengawas) {
    const el = document.getElementById('status-simpan-pengaturan');
    if (el) el.textContent = 'Nama pengawas wajib diisi.';
    return;
  }

  SIGAPState.updatePengaturan(data);

  const el = document.getElementById('status-simpan-pengaturan');
  if (el) el.textContent = 'Tersimpan ke database pada ' + SIGAPState.nowStr();
}

function tampilStatus(key, status) {
  const badge = document.getElementById('integrasi-' + key + '-badge');
  const detail = document.getElementById('integrasi-' + key + '-detail');
  if (!badge || !detail) return;

  const aman = (status === 'Terhubung');
  badge.textContent = status || 'Belum Diketahui';
  badge.className = 'badge ' + (aman ? 'badge-green' : 'badge-orange');
}

function muatStatusIntegrasi() {
  ['db', 'mqtt', 'cctv', 'gelang'].forEach(function(key) {
    const badge = document.getElementById('integrasi-' + key + '-badge');
    if (badge) { badge.textContent = 'Memeriksa...'; badge.className = 'badge'; }
  });

  SIGAPState.loadKoneksi()
    .then(function(k) {
      if (!k) return;
      tampilStatus('db', k.database && k.database.status);
      tampilStatus('mqtt', k.mqtt && k.mqtt.status);
      tampilStatus('cctv', k.cctvAI && k.cctvAI.status);
      tampilStatus('gelang', k.gelangESP32 && k.gelangESP32.status);

      const detailMap = {
        db: k.database && k.database.detail,
        mqtt: k.mqtt && k.mqtt.detail,
        cctv: k.cctvAI && k.cctvAI.detail,
        gelang: k.gelangESP32 && k.gelangESP32.detail
      };
      Object.keys(detailMap).forEach(function(key) {
        const el = document.getElementById('integrasi-' + key + '-detail');
        if (el) el.textContent = detailMap[key] || '—';
      });
    })
    .catch(function(err) {
      console.warn('[SIGAP] Gagal memuat status integrasi:', err);
      ['db', 'mqtt', 'cctv', 'gelang'].forEach(function(key) {
        const badge = document.getElementById('integrasi-' + key + '-badge');
        const detail = document.getElementById('integrasi-' + key + '-detail');
        if (badge) { badge.textContent = 'Gagal Memeriksa'; badge.className = 'badge badge-red'; }
        if (detail) detail.textContent = 'Terjadi kesalahan saat memeriksa status.';
      });
    });
}

async function initPage() {
  try { await SIGAPState.loadAll(); } catch (e) { /* pesan error sudah ditampilkan */ }
  isiFormPengaturan();
  muatStatusIntegrasi();
}
</script>
