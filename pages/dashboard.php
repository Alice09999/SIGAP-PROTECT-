<?php
$page = 'dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content" id="main-content">
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<div class="page-content page-enter">
  
  <!-- Page Header -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Dashboard</h2>
      <p class="page-sub">Ringkasan keselamatan pekerja</p>
    </div>
  </div>

  <!-- Stat Cards -->
  <div class="stat-cards" id="stat-cards">
    <div class="stat-card">
      <div class="stat-icon orange"><i data-lucide="users"></i></div>
      <div class="stat-body">
        <div class="stat-label">Total Pekerja</div>
        <div class="stat-value" id="stat-total-pekerja">0</div>
        <div class="stat-hint">Pekerja terdaftar</div>
      </div>
    </div>
    <a href="gelang.php" class="stat-card" style="text-decoration:none;color:inherit;cursor:pointer" title="Buka Monitoring Gelang PROTECT">
      <div class="stat-icon green"><i data-lucide="watch"></i></div>
      <div class="stat-body">
        <div class="stat-label">Gelang Aktif</div>
        <div class="stat-value" id="stat-gelang-aktif">0</div>
        <div class="stat-hint">Kelola di Absensi &amp; Gelang &rarr;</div>
      </div>
    </a>
    <div class="stat-card">
      <div class="stat-icon yellow"><i data-lucide="hard-hat"></i></div>
      <div class="stat-body">
        <div class="stat-label">Pelanggaran APD</div>
        <div class="stat-value" id="stat-pelanggaran-apd">0</div>
        <div class="stat-hint">Total insiden tercatat</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i data-lucide="activity"></i></div>
      <div class="stat-body">
        <div class="stat-label">Dugaan Jatuh</div>
        <div class="stat-value" id="stat-dugaan-jatuh">0</div>
        <div class="stat-hint">Total peringatan sensor</div>
      </div>
    </div>
  </div>

  <!-- Live CCTV & AI APD Monitoring (Prominent Dashboard Section) -->
  <div class="card" style="margin-bottom:20px;padding:20px">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--border)">
      <div>
        <div style="display:flex;align-items:center;gap:8px">
          <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:6px;background:var(--orange-soft);color:var(--orange)">
            <i data-lucide="video" style="width:16px;height:16px"></i>
          </span>
          <span class="card-title" style="font-size:16px">Live CCTV & Deteksi APD Real-Time</span>
          <span class="badge badge-gray cctv-stream-status-badge" style="font-size:10px">OFFLINE</span>
        </div>
        <div class="card-sub" style="margin-top:3px">
          Pengawasan visual langsung area kerja dengan AI Vision YOLOv8 & sinyal getar personal
        </div>
      </div>
    </div>

    <!-- CCTV Grid (Video + APD Status) -->
    <div class="cctv-layout">
      <!-- Kolom Kiri: Video Feed & Switcher -->
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;flex-wrap:wrap;gap:8px">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <span class="cctv-active-cam-title" style="font-size:14px;font-weight:700;color:var(--text)">Kamera 01 — Area Konstruksi Barat</span>
            <button type="button" class="btn btn-secondary btn-sm" onclick="SIGAPCctv.promptEditLokasi()" title="Ubah Nama Tempat Kamera" style="font-size:11px;padding:3px 8px;display:inline-flex;align-items:center;gap:4px">
              <i data-lucide="edit-3" style="width:12px;height:12px"></i> Ubah Lokasi
            </button>
            <span class="badge badge-orange cctv-live-badge" style="font-size:10px">SIMULASI</span>
          </div>
        </div>

        <!-- Video Player Preview Box -->
        <div class="cctv-preview" id="cctv-preview-box">
          <!-- Top Overlay: REC + Tag + Dots -->
          <div class="cctv-top-overlay">
            <div style="display:flex;align-items:center;gap:10px">
              <div class="cctv-rec-badge"><span class="cctv-rec-dot"></span> REC</div>
              <span class="badge badge-orange cctv-active-cam-tag" style="font-size:10px;padding:2px 8px;letter-spacing:0.5px">CAM-01</span>
            </div>
            <!-- Dot Switcher -->
            <div class="cctv-dots-indicator" title="Pilih Kamera Langsung">
              <span class="cctv-dot active" data-cam-idx="0" onclick="SIGAPCctv.switchCamera(0)" title="Kamera 01"></span>
              <span class="cctv-dot" data-cam-idx="1" onclick="SIGAPCctv.switchCamera(1)" title="Kamera 02"></span>
              <span class="cctv-dot" data-cam-idx="2" onclick="SIGAPCctv.switchCamera(2)" title="Kamera 03"></span>
              <span class="cctv-dot" data-cam-idx="3" onclick="SIGAPCctv.switchCamera(3)" title="Kamera 04"></span>
            </div>
          </div>

          <!-- Tombol Geser Kamera Kiri & Kanan (Floating Video Arrows) -->
          <button type="button" class="cctv-nav-arrow prev" onclick="SIGAPCctv.prevCamera()" title="Geser ke kamera sebelumnya">
            <i data-lucide="chevron-left" style="width:22px;height:22px"></i>
          </button>
          <button type="button" class="cctv-nav-arrow next" onclick="SIGAPCctv.nextCamera()" title="Geser ke kamera selanjutnya (Kamera 2, dll)">
            <i data-lucide="chevron-right" style="width:22px;height:22px"></i>
          </button>

          <!-- Video Canvas / Overlay Feed -->
          <div class="cctv-overlay" id="cctv-overlay">
            <div class="detection-box" id="deteksi-helm" style="top:18%;left:42%;width:16%;height:22%;border-color:var(--red)">
              <div class="detection-label" id="label-deteksi-helm" style="background:var(--red)">⚠️ Tanpa Helm (96% Conf)</div>
            </div>
            <div class="detection-box" id="deteksi-rompi" style="top:41%;left:38%;width:24%;height:32%;border-color:var(--red)">
              <div class="detection-label" id="label-deteksi-rompi" style="background:var(--red)">⚠️ Tanpa Rompi (94% Conf)</div>
            </div>
            <div class="detection-box" id="deteksi-sepatu" style="top:74%;left:40%;width:20%;height:18%;border-color:var(--red)">
              <div class="detection-label" id="label-deteksi-sepatu" style="background:var(--red)">⚠️ Tanpa Sepatu (91% Conf)</div>
            </div>
          </div>

          <!-- Bottom Status Bar -->
          <div class="cctv-status-bar">
            <div><i data-lucide="map-pin" style="width:12px;height:12px;display:inline"></i> <span class="cctv-active-cam-loc">Sektor B2 — Proyek Gedung A</span></div>
            <div class="cctv-live-timestamp">2026-11-15 --:--:--</div>
          </div>
        </div>

        <!-- AI Engine Bar -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;padding:8px 12px;background:var(--cream);border-radius:8px;font-size:11.5px;color:var(--text-muted);border:1px solid var(--border)">
          <span><b>AI Engine:</b> <span class="cctv-ai-engine-text">YOLOv8 APD Classifier (Stream 01)</span></span>
          <span id="label-status-deteksi" class="badge badge-green">Status: Normal / APD Lengkap</span>
        </div>
      </div>

      <!-- Kolom Kanan: Status APD & Sinyal Getar -->
      <div style="display:flex;flex-direction:column;gap:14px">
        <!-- Status APD -->
        <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius-sm);padding:14px">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <div>
              <div style="font-size:13.5px;font-weight:700;color:var(--text);display:flex;align-items:center;gap:6px">
                Status Kelengkapan APD
                <span class="badge badge-orange" style="font-size:9.5px;padding:2px 6px">Monitoring Terpadu</span>
              </div>
              <div style="font-size:11px;color:var(--text-muted)">Hasil verifikasi deteksi visual AI seluruh kamera</div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" style="font-size:11px;padding:3px 8px" onclick="SIGAPCctv.resetAllCameras()">Reset Normal</button>
          </div>

          <div class="apd-items" style="gap:8px">
            <div class="apd-item aman" id="apd-item-helm" style="padding:8px 10px;cursor:pointer" onclick="SIGAPCctv.clickAPDUi('helm')" title="Klik untuk simulasi pakai / lepas Helm pada kamera ini">
              <div class="apd-icon" style="width:30px;height:30px">
                <i data-lucide="hard-hat" style="width:16px;height:16px"></i>
              </div>
              <div class="apd-label" style="font-size:12.5px">Helm Keselamatan</div>
              <div class="apd-status" id="apd-status-helm" style="font-size:11px">Terpasang Lengkap</div>
            </div>

            <div class="apd-item aman" id="apd-item-rompi" style="padding:8px 10px;cursor:pointer" onclick="SIGAPCctv.clickAPDUi('rompi')" title="Klik untuk simulasi pakai / lepas Rompi pada kamera ini">
              <div class="apd-icon" style="width:30px;height:30px">
                <i data-lucide="shield" style="width:16px;height:16px"></i>
              </div>
              <div class="apd-label" style="font-size:12.5px">Rompi Reflektif</div>
              <div class="apd-status" id="apd-status-rompi" style="font-size:11px">Terpasang Lengkap</div>
            </div>

            <div class="apd-item aman" id="apd-item-sepatu" style="padding:8px 10px;cursor:pointer" onclick="SIGAPCctv.clickAPDUi('sepatu')" title="Klik untuk simulasi pakai / lepas Sepatu pada kamera ini">
              <div class="apd-icon" style="width:30px;height:30px">
                <i data-lucide="footprints" style="width:16px;height:16px"></i>
              </div>
              <div class="apd-label" style="font-size:12.5px">Sepatu Keselamatan</div>
              <div class="apd-status" id="apd-status-sepatu" style="font-size:11px">Terpasang Lengkap</div>
            </div>
          </div>
          <div style="font-size:10.5px;color:var(--text-muted);margin-top:8px;text-align:right">
            💡 <i>Klik item APD untuk simulasi perubahan status kamera</i>
          </div>
        </div>

        <!-- Identifikasi & Getar Gelang -->
        <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius-sm);padding:14px">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
            <div style="font-size:13.5px;font-weight:700;color:var(--text)">Identifikasi & Sinyal Getar</div>
            <span id="identitas-kamera-badge" class="badge badge-orange" style="font-size:10px;padding:2px 7px">Kamera 02</span>
          </div>

          <!-- Warning banner jika ada pelanggaran di kamera lain -->
          <div id="identitas-warning-other-cam" style="display:none;background:#FEF2F2;border:1px solid #FECACA;border-radius:6px;padding:7px 10px;margin-bottom:10px;font-size:11.5px;color:var(--red);cursor:pointer;justify-content:space-between;align-items:center" onclick="SIGAPCctv.jumpToViolatingCamera()" title="Klik untuk membuka kamera yang melanggar">
            <span style="display:flex;align-items:center;gap:6px">
              <span style="width:6px;height:6px;border-radius:50%;background:#EF4444;display:inline-block;animation:pulse 1.2s infinite"></span>
              <span><b>Pelanggaran K3:</b> <span id="warning-other-cam-text">Udin — Kamera 02 (Tanpa Rompi)</span></span>
            </span>
            <span style="font-weight:700;text-decoration:underline;font-size:11px">Lihat Feed ➔</span>
          </div>

          <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:10px 12px;margin-bottom:10px">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:11.5px">
              <span style="color:var(--text-muted)">Status Identitas:</span>
              <span id="identitas-status" class="badge badge-green" style="font-size:10px;padding:2px 7px">Terverifikasi (Simulasi)</span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:11.5px">
              <span style="color:var(--text-muted)">Kamera Pemantau:</span>
              <span id="identitas-kamera" style="font-weight:700;color:var(--text)">Kamera 02 — Area Fabrikasi & Pengelasan</span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:11.5px">
              <span style="color:var(--text-muted)">Pekerja Terpantau:</span>
              <span id="identitas-nama" style="font-weight:700;color:var(--text)">Udin Wahyudi (WRK-002) — Kamera 02</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:11.5px">
              <span style="color:var(--text-muted)">Gelang Terpasang:</span>
              <span id="identitas-gelang" style="font-weight:700;color:var(--orange)">PROTECT-002</span>
            </div>
          </div>

          <button type="button" class="btn btn-primary btn-sm" id="btn-kirim-getar-personal" style="width:100%;justify-content:center;padding:9px" onclick="SIGAPCctv.kirimPeringatanGetarKameraAktif()">
            <i data-lucide="zap"></i> Kirim Peringatan Getar ke Gelang
          </button>
          
          <div style="font-size:10.5px;color:var(--text-muted);margin-top:8px;text-align:center;line-height:1.3" id="keterangan-getar-personal">
            Getaran motor V919 pada gelang akan langsung aktif memberi peringatan personal ke pekerja.
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Status Gelang PROTECT (Full Width Card) -->
  <div class="card" style="margin-top:20px;padding:20px">
    <div class="card-header" style="margin-bottom:12px">
      <div>
        <div class="card-title">Status Gelang PROTECT</div>
        <div class="card-sub">Monitoring koneksi perangkat pintar ESP32-C3 pekerja</div>
      </div>
      <a href="gelang.php" class="btn btn-secondary btn-sm">
        <i data-lucide="watch"></i> Kelola Gelang
      </a>
    </div>
    <div id="gelang-status-list" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:12px">
      <!-- Rendered by JS -->
    </div>
  </div>

  <!-- Insiden Memerlukan Tindakan Segera (Full Width) -->
  <div class="card" style="margin-top:20px;padding:20px">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--border)">
      <div>
        <div style="display:flex;align-items:center;gap:8px">
          <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:6px;background:var(--red-soft);color:var(--red)">
            <i data-lucide="alert-triangle" style="width:16px;height:16px"></i>
          </span>
          <span class="card-title" style="font-size:16px">Insiden Perlu Perhatian & Tindakan Cepat</span>
          <span class="badge badge-red" id="badge-jumlah-insiden-aktif" style="font-size:10px;font-weight:700">0 AKTIF</span>
        </div>
        <div class="card-sub" style="margin-top:3px">
          Monitoring kejadian darurat (Dugaan Jatuh sensor IMU, Panggilan SOS, dan Pelanggaran APD) yang membutuhkan penanganan pengawas K3
        </div>
      </div>
      
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-danger btn-sm" onclick="bukaModalSimulasiJatuh()">
          <i data-lucide="activity"></i> Simulasikan Dugaan Jatuh
        </button>
        <a href="insiden.php" class="btn btn-secondary btn-sm" title="Buka Halaman Insiden Lengkap">
          <i data-lucide="external-link"></i> Halaman Insiden
        </a>
      </div>
    </div>

    <!-- Container Insiden Aktif -->
    <div id="insiden-aktif-list" style="display:flex;flex-direction:column;gap:10px">
      <!-- Diisi oleh JS -->
    </div>
  </div>

</div><!-- /page-content -->
</div><!-- /main-content -->

<!-- Modal Simulasi Dugaan Jatuh -->
<div class="modal-overlay" id="modal-simulasi-jatuh">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-header">
      <div style="display:flex;align-items:center;gap:8px">
        <span style="color:var(--red)"><i data-lucide="activity"></i></span>
        <span class="modal-title">Simulasikan Kejadian Jatuh</span>
      </div>
      <button class="icon-btn" onclick="closeModal('modal-simulasi-jatuh')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Pilih Pekerja yang Terdeteksi Jatuh</label>
        <select id="simulasi-jatuh-pekerja-select" class="form-control">
          <!-- Diisi JS -->
        </select>
      </div>

      <div style="background:#FEF2F2;border:1px solid #FEE2E2;border-radius:8px;padding:12px;margin-bottom:10px">
        <div style="font-size:12px;font-weight:700;color:var(--red);margin-bottom:4px">
          🚨 Mekanisme Deteksi AIoT Smartband:
        </div>
        <div style="font-size:11.5px;color:var(--text);line-height:1.4">
          Sensor <b>GY-521 (IMU 6-Axis)</b> pada gelang ESP32-C3 mendeteksi perubahan akselerasi free-fall mendadak di atas ambang batas <b>> 3.2G</b> yang disusul oleh orientasi inersia diam (kehilangan kesadaran).
        </div>
      </div>

      <div style="font-size:11px;color:var(--text-muted)">
        Kejadian akan otomatis dicatat ke daftar <b>Insiden</b> dan memicu notifikasi peringatan kritis di dashboard.
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeModal('modal-simulasi-jatuh')">Batal</button>
      <button type="button" class="btn btn-danger" onclick="jalankanSimulasiJatuh()">
        <i data-lucide="alert-octagon"></i> Pemicu Insiden Jatuh
      </button>
    </div>
  </div>
</div>

<!-- Modal Simulasi Pelanggaran APD -->
<div class="modal-overlay" id="modal-simulasi-cctv">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">Simulasikan Pelanggaran APD</span>
      <button class="icon-btn" onclick="closeModal('modal-simulasi-cctv')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Pilih Kamera Target</label>
        <select id="simulasi-kamera-select" class="form-control" onchange="sinkronisasiPekerjaKamera(this.value)">
          <option value="0">Kamera 01 — Area Konstruksi Barat (Aditya Pratama)</option>
          <option value="1">Kamera 02 — Area Fabrikasi & Pengelasan (Nadia Putri)</option>
          <option value="2">Kamera 03 — Area Scaffolding & Crane (Rizky Mahendra)</option>
          <option value="3">Kamera 04 — Gerbang Masuk & Pos APD (Fajar Ramadhan)</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Pilih Pekerja Simulasi</label>
        <select id="simulasi-pekerja-select" class="form-control">
          <!-- Diisi JS -->
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Jenis Pelanggaran APD</label>
        <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px">
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
            <input type="checkbox" id="chk-tanpa-helm" checked> Tanpa Helm Keselamatan
          </label>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
            <input type="checkbox" id="chk-tanpa-rompi"> Tanpa Rompi Reflektif
          </label>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
            <input type="checkbox" id="chk-tanpa-sepatu"> Tanpa Sepatu Keselamatan
          </label>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Status Verifikasi Identitas</label>
        <select id="simulasi-verifikasi-select" class="form-control">
          <option value="pasti">Identitas Terverifikasi (Pasti)</option>
          <option value="belum">Identitas Belum Pasti</option>
        </select>
      </div>

      <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:10px 12px;font-size:11.5px;color:var(--text-muted)">
        ⚠️ <b>Catatan:</b> Bounding box dan notifikasi pelanggaran yang muncul adalah visualisasi simulasi AI Vision untuk demonstrasi kompetisi GEMATIK VI 2026.
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeModal('modal-simulasi-cctv')">Batal</button>
      <button type="button" class="btn btn-primary" onclick="terapkanSimulasiAPD()">
        <i data-lucide="check"></i> Terapkan Simulasi
      </button>
    </div>
  </div>
</div>

<!-- Modal Edit Nama Tempat Kamera -->
<div class="modal-overlay" id="modal-edit-lokasi">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-header">
      <div style="display:flex;align-items:center;gap:8px">
        <span style="color:var(--orange)"><i data-lucide="map-pin"></i></span>
        <span class="modal-title" id="modal-edit-lokasi-header">Ubah Nama Tempat Kamera 01</span>
      </div>
      <button class="icon-btn" onclick="SIGAPCctv.tutupModalEditLokasi()"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <p style="font-size:12.5px;color:var(--text-muted);margin-bottom:12px;line-height:1.4">
        Ubah nama tempat/lokasi yang dipantau kamera ini. Format <b>Kamera <span id="modal-edit-nomor-badge">01</span> — [Nama Tempat]</b> akan otomatis diperbarui.
      </p>
      <div class="form-group">
        <label class="form-label" style="font-weight:600">Nama Tempat / Lokasi Baru:</label>
        <input type="text" class="form-control" id="input-edit-nama-tempat" placeholder="Contoh: Area Konstruksi Barat, Gudang Fabrikasi, dsb." onkeydown="if(event.key==='Enter') SIGAPCctv.simpanEditLokasi()">
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="SIGAPCctv.tutupModalEditLokasi()">Batal</button>
      <button type="button" class="btn btn-primary" onclick="SIGAPCctv.simpanEditLokasi()">
        <i data-lucide="check"></i> Simpan Nama Tempat
      </button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Dashboard runtime logic
let insidenChart = null;

async function initPage() {
  try { await SIGAPState.loadAll(); } catch (e) { /* pesan error sudah ditampilkan */ }

  loadStats();
  renderGelangStatus();
  renderInsidenAktif();
  if (document.getElementById('chart-insiden')) initChart();
  if (typeof SIGAPCctv !== 'undefined') {
    await SIGAPCctv.init();
  }
  if (window.location.search.includes('simulasi=jatuh')) {
    setTimeout(() => {
      SIGAPSimulator.simulasiDugaanJatuh('WRK-003');
    }, 400);
  }
}

function bukaModalSimulasiCCTV() {
  const selKam = document.getElementById('simulasi-kamera-select');
  if (selKam && typeof SIGAPCctv !== 'undefined') {
    selKam.value = SIGAPCctv.getActiveCameraIndex();
  }
  populasiPekerjaSelect();
  openModal('modal-simulasi-cctv');
}

function sinkronisasiPekerjaKamera(camIdx) {
  if (typeof SIGAPCctv === 'undefined') return;
  const cameras = SIGAPCctv.getCameras();
  const cam = cameras[parseInt(camIdx)];
  if (!cam) return;
  const selPekerja = document.getElementById('simulasi-pekerja-select');
  if (selPekerja) {
    selPekerja.value = cam.pekerjaId;
  }
}

function populasiPekerjaSelect() {
  const sel = document.getElementById('simulasi-pekerja-select');
  if (!sel) return;
  const pekerja = SIGAPState.getPekerja();
  sel.innerHTML = pekerja.map(p => `
    <option value="${p.id}">${p.nama} (${p.id}) — Gelang: ${p.gelang}</option>
  `).join('');
  
  if (typeof SIGAPCctv !== 'undefined') {
    const curCam = SIGAPCctv.getActiveCamera();
    if (curCam && curCam.pekerjaId) {
      sel.value = curCam.pekerjaId;
    }
  }
}

function terapkanSimulasiAPD() {
  const camIdx = parseInt(document.getElementById('simulasi-kamera-select').value) || 0;
  const pId = document.getElementById('simulasi-pekerja-select').value;
  const missingHelm = document.getElementById('chk-tanpa-helm').checked;
  const missingRompi = document.getElementById('chk-tanpa-rompi').checked;
  const missingSepatu = document.getElementById('chk-tanpa-sepatu').checked;
  const verif = document.getElementById('simulasi-verifikasi-select').value;

  closeModal('modal-simulasi-cctv');

  const missing = [];
  if (missingHelm) missing.push('helm');
  if (missingRompi) missing.push('rompi');
  if (missingSepatu) missing.push('sepatu');

  // Ganti kamera ke kamera target dan terapkan simulasi
  if (typeof SIGAPCctv !== 'undefined') {
    SIGAPCctv.switchCamera(camIdx, true);
    SIGAPCctv.terapkanSimulasi(camIdx, pId, missing, verif);
  }

  loadStats();
  renderInsidenAktif();
}

function bukaModalSimulasiJatuh() {
  const sel = document.getElementById('simulasi-jatuh-pekerja-select');
  if (sel) {
    const pekerja = SIGAPState.getPekerja().filter(p => p.status === 'Aktif');
    sel.innerHTML = pekerja.map(p => `
      <option value="${p.id}">${p.nama} (${p.id}) — Gelang: ${p.gelang}</option>
    `).join('');
  }
  openModal('modal-simulasi-jatuh');
}

function jalankanSimulasiJatuh() {
  const sel = document.getElementById('simulasi-jatuh-pekerja-select');
  if (!sel || !sel.value) return;
  const pId = sel.value;
  closeModal('modal-simulasi-jatuh');

  // Trigger mesin simulasi dugaan jatuh (otomatis masuk insiden & notifikasi)
  SIGAPSimulator.simulasiDugaanJatuh(pId);
  loadStats();
  renderInsidenAktif();
}

function tanganiInsidenDashboard(id, statusBaru) {
  SIGAPState.updateInsiden(id, { status: statusBaru });
  const ins = SIGAPState.getInsiden().find(x => x.id === id);
  const p = ins ? getPekerjaById(ins.pekerjaId) : null;
  const namaP = p ? p.nama : (ins ? ins.pekerjaId : '');

  if (statusBaru === 'Selesai') {
    SIGAPSimulator.showToast(`✅ Insiden ${id} (${ins ? ins.jenis : ''}) ditandai selesai. Kondisi ${namaP} terkonfirmasi aman.`, 'sukses');
    SIGAPSimulator.tambahRiwayat('Insiden', `Insiden ${id} diselesaikan`, `Pekerja: ${namaP} — Ditangani Pengawas K3`, 'Pengawas K3');
  } else if (statusBaru === 'Diproses') {
    SIGAPSimulator.showToast(`⏱ Insiden ${id} sedang diproses penanganan lapangan.`, 'info');
  }

  loadStats();
  renderInsidenAktif();
}

function loadStats() {
  const stats = SIGAPState.getStats();
  animateStatCard('stat-total-pekerja', stats.totalPekerja);
  animateStatCard('stat-gelang-aktif', stats.gelangAktif);
  animateStatCard('stat-pelanggaran-apd', stats.pelanggaranAPD);
  animateStatCard('stat-dugaan-jatuh', stats.dugaanJatuh);
}

function animateStatCard(id, target) {
  const el = document.getElementById(id);
  if (!el) return;
  let cur = 0;
  const dur = 700;
  const step = Math.max(1, target / (dur / 16));
  const timer = setInterval(() => {
    cur += step;
    if (cur >= target) {
      el.textContent = target;
      clearInterval(timer);
    } else {
      el.textContent = Math.floor(cur);
    }
  }, 16);
}

function renderGelangStatus() {
  const list = document.getElementById('gelang-status-list');
  if (!list) return;
  const gelangData = SIGAPState.getGelang();
  const pekerjaData = SIGAPState.getPekerja();
  
  list.innerHTML = gelangData.map(g => {
    const p = pekerjaData.find(x => x.id === g.pekerja);
    const badgeClass = g.status === 'Aktif' ? 'badge-green' : 'badge-gray';
    const dotClass = g.status === 'Aktif' ? 'aktif' : 'tidak-aktif';
    const jamKerja = g.jamKerja ? `<div style="font-size:10.5px;color:var(--orange);margin-top:2px">🕒 ${g.jamKerja}</div>` : '';
    return `
      <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:8px;border:1px solid var(--border);background:var(--cream)">
        <div style="display:flex;align-items:center;gap:10px">
          <span class="status-dot ${dotClass}"></span>
          <div>
            <div style="font-size:13.5px;font-weight:700;color:var(--text)">${g.id}</div>
            <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px">${p ? p.nama : '<span style="color:var(--text-muted)">Gelang Belum Terpakai</span>'}</div>
            ${jamKerja}
          </div>
        </div>
        <span class="badge ${badgeClass}">${g.status}</span>
      </div>`;
  }).join('');
}

function renderInsidenAktif() {
  const list = document.getElementById('insiden-aktif-list');
  const badgeJumlah = document.getElementById('badge-jumlah-insiden-aktif');
  if (!list) return;

  const insiden = SIGAPState.getInsiden()
    .filter(i => i.status !== 'Selesai' && i.status !== 'Alarm Palsu');

  if (badgeJumlah) {
    badgeJumlah.textContent = `${insiden.length} AKTIF`;
    badgeJumlah.className = insiden.length > 0 ? 'badge badge-red' : 'badge badge-green';
  }

  if (!insiden.length) {
    list.innerHTML = `
      <div class="empty-state" style="padding:28px 16px;text-align:center">
        <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2" style="margin-bottom:6px">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        <div style="font-size:14px;font-weight:700;color:var(--text)">Semua Aman</div>
        <p style="font-size:12px;color:var(--text-muted);margin-top:2px">Tidak ada insiden darurat atau pelanggaran APD yang belum selesai saat ini.</p>
      </div>`;
    return;
  }

  list.innerHTML = insiden.map(i => {
    const p = getPekerjaById(i.pekerjaId);
    const namaPekerja = p ? p.nama : (i.pekerjaId || 'Pekerja Lapangan');
    const gelangPekerja = p ? p.gelang : (i.sumber || 'PROTECT-???');
    const isJatuh = (i.jenis === 'Dugaan Jatuh');
    const isSOS = (i.jenis === 'SOS');

    const borderLeftColor = isJatuh ? 'var(--red)' : isSOS ? '#DC2626' : 'var(--orange)';
    const badgeType = isJatuh
      ? '<span class="badge badge-red" style="font-size:11px;font-weight:700"><span style="width:6px;height:6px;border-radius:50%;background:#EF4444;display:inline-block;margin-right:4px;animation:pulse 1.2s infinite"></span>🚨 KRITIS — DUGAAN JATUH</span>'
      : isSOS
      ? '<span class="badge badge-yellow" style="font-size:11px;font-weight:700">🆘 SOS DARURAT</span>'
      : '<span class="badge badge-orange" style="font-size:11px;font-weight:700">⚠️ PELANGGARAN APD</span>';

    const sensorText = isJatuh
      ? `Sensor <b>GY-521 (IMU 6-Axis)</b> pada gelang <b>${gelangPekerja}</b> mendeteksi akselerasi free-fall > 3.2G.`
      : isSOS
      ? `Tombol darurat manual ditekan pada gelang <b>${gelangPekerja}</b> di area kerja.`
      : (i.keterangan || 'Pelanggaran kelengkapan APD terpantau visual.');

    return `
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:12px 14px;border-radius:8px;border:1px solid var(--border);border-left:4px solid ${borderLeftColor};background:var(--white)">
        <div style="flex:1;min-width:260px">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
            ${badgeType}
            <span style="font-size:11px;color:var(--text-muted);font-weight:600">ID: ${i.id}</span>
            <span style="font-size:11px;color:var(--text-muted)">• ${i.waktu}</span>
          </div>
          <div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:2px">
            ${namaPekerja} <span style="font-size:11.5px;font-weight:500;color:var(--text-muted)">(${p ? p.divisi : 'Lapangan'})</span> — Gelang: <span style="color:var(--orange);font-weight:700">${gelangPekerja}</span>
          </div>
          <div style="font-size:11.5px;color:var(--text-muted);line-height:1.4">
            ${sensorText}
          </div>
        </div>

        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
          <div style="margin-right:4px">
            ${getStatusBadge(i.status)}
          </div>
          ${i.status !== 'Diproses' ? `
            <button type="button" class="btn btn-secondary btn-sm" style="font-size:11px;padding:4px 8px" onclick="tanganiInsidenDashboard('${i.id}', 'Diproses')" title="Tandai sedang ditangani">
              <i data-lucide="clock" style="width:12px;height:12px"></i> Tangani
            </button>
          ` : ''}
          <button type="button" class="btn btn-success btn-sm" style="font-size:11px;padding:4px 10px" onclick="tanganiInsidenDashboard('${i.id}', 'Selesai')" title="Selesaikan insiden ini">
            <i data-lucide="check" style="width:12px;height:12px"></i> Selesai
          </button>
        </div>
      </div>`;
  }).join('');

  if (typeof lucide !== 'undefined') lucide.createIcons();
}

function initChart() {
  const ctx = document.getElementById('chart-insiden');
  if (!ctx) return;
  const data = SIGAPState.getGrafik();
  
  if (insidenChart) {
    insidenChart.destroy();
  }

  insidenChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: data.map(d => d.label),
      datasets: [
        {
          label: 'Pelanggaran APD',
          data: data.map(d => d.pelanggaran),
          backgroundColor: '#F97316',
          borderRadius: 4,
          maxBarThickness: 24,
        },
        {
          label: 'Dugaan Jatuh',
          data: data.map(d => d.jatuh),
          backgroundColor: '#DC2626',
          borderRadius: 4,
          maxBarThickness: 24,
        },
        {
          label: 'SOS',
          data: data.map(d => d.sos),
          backgroundColor: '#D97706',
          borderRadius: 4,
          maxBarThickness: 24,
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'top',
          labels: { boxWidth: 12, font: { size: 11, family: 'Inter' }, color: '#877466' }
        },
        tooltip: {
          backgroundColor: '#29231F',
          titleColor: '#FFFFFF',
          bodyColor: '#FFF9F3',
          padding: 10,
          cornerRadius: 8
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { color: '#877466', font: { size: 11 } }
        },
        y: {
          beginAtZero: true,
          grid: { color: '#F3E7DB' },
          ticks: { color: '#877466', font: { size: 11 }, stepSize: 1 }
        }
      }
    }
  });
}

function updateAktivitasTerbaru() {
  // Aktivitas terbaru di dashboard dihilangkan sesuai permintaan
}

function updateTabelInsiden() {
  renderInsidenAktif();
}

function updateTabelGelang() {
  renderGelangStatus();
}
</script>
