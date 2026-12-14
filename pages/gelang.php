<?php
$page = 'gelang';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content" id="main-content">
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<div class="page-content page-enter">
  
  <!-- Page Header -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Monitoring Gelang PROTECT</h2>
      <p class="page-sub">Pendataan penyerahan gelang pintar K3 kepada pekerja sebelum memasuki area kerja</p>
    </div>
    <div class="page-header-right" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
      <button class="btn btn-primary" onclick="bukaModalTugaskanGelang()">
        <i data-lucide="user-check"></i> Absen & Pasangkan Gelang
      </button>
    </div>
  </div>

  <!-- Ringkasan Status Presensi & Gelang (3 Mini KPI) -->
  <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:14px;margin-bottom:16px">
    <div class="card" style="padding:14px 18px;display:flex;align-items:center;gap:14px">
      <div style="width:42px;height:42px;border-radius:10px;background:var(--orange-soft);color:var(--orange);display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <i data-lucide="watch" style="width:22px;height:22px"></i>
      </div>
      <div>
        <div style="font-size:11.5px;color:var(--text-muted);font-weight:600">Total Unit Gelang</div>
        <div style="font-size:20px;font-weight:800;color:var(--text)" id="count-total-gelang">0</div>
      </div>
    </div>

    <div class="card" style="padding:14px 18px;display:flex;align-items:center;gap:14px">
      <div style="width:42px;height:42px;border-radius:10px;background:#ECFDF5;color:#10B981;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <i data-lucide="user-check" style="width:22px;height:22px"></i>
      </div>
      <div>
        <div style="font-size:11.5px;color:var(--text-muted);font-weight:600">Aktif Dipakai Kerja</div>
        <div style="font-size:20px;font-weight:800;color:var(--text)" id="count-gelang-aktif">0</div>
      </div>
    </div>

    <div class="card" style="padding:14px 18px;display:flex;align-items:center;gap:14px">
      <div style="width:42px;height:42px;border-radius:10px;background:#F1F5F9;color:#64748B;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <i data-lucide="inbox" style="width:22px;height:22px"></i>
      </div>
      <div>
        <div style="font-size:11.5px;color:var(--text-muted);font-weight:600">Gelang Belum Terpakai</div>
        <div style="font-size:20px;font-weight:800;color:var(--text)" id="count-gelang-tersedia">0</div>
      </div>
    </div>
  </div>

  <!-- Gelang Cards Grid -->
  <div class="gelang-grid" id="gelang-cards-container">
    <!-- Rendered by JS -->
  </div>

</div><!-- /page-content -->
</div><!-- /main-content -->

<!-- Modal Presensi & Penugasan Gelang (Disederhanakan: Nama Pekerja & Jam Kerja) -->
<div class="modal-overlay" id="modal-tugaskan-gelang">
  <div class="modal-box" style="max-width:480px">
    <div class="modal-header">
      <div style="display:flex;align-items:center;gap:10px">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;background:var(--orange-soft);color:var(--orange)">
          <i data-lucide="user-check" style="width:18px;height:18px"></i>
        </span>
        <div>
          <span class="modal-title" style="font-size:15.5px">Presensi & Penugasan Gelang</span>
          <div style="font-size:11.5px;color:var(--text-muted)">Masukkan nama pekerja dan jam kerja untuk penyerahan gelang</div>
        </div>
      </div>
      <button class="icon-btn" onclick="closeModal('modal-tugaskan-gelang')"><i data-lucide="x"></i></button>
    </div>
    <form id="form-tugaskan-gelang" onsubmit="simpanPenugasanGelang(event)">
      <div class="modal-body">
        
        <!-- Pilihan Gelang -->
        <div class="form-group mb-16">
          <label class="form-label" style="display:flex;justify-content:space-between;align-items:center">
            <span><b>Perangkat Gelang:</b></span>
            <span class="badge badge-orange" style="font-size:10px;padding:2px 8px">ESP32-C3 Firmware</span>
          </label>
          <select id="tugas-gelang-id" class="form-control" onchange="onSelectGelangChange()" required>
            <!-- Diisi oleh JS: PROTECT-001 s/d PROTECT-005 -->
          </select>
          <div id="wrapper-gelang-baru" style="display:none;margin-top:8px">
            <input type="text" id="tugas-gelang-baru-id" class="form-control" placeholder="Contoh: PROTECT-006">
          </div>
        </div>

        <!-- Nama Pekerja -->
        <div class="form-group mb-16">
          <label class="form-label"><b>Nama Pekerja:</b></label>
          <input type="text" id="tugas-nama-pekerja" list="datalist-pekerja" class="form-control" placeholder="Ketik atau pilih nama pekerja..." required autocomplete="off">
          <datalist id="datalist-pekerja">
            <!-- Diisi oleh JS -->
          </datalist>
          <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
            Ketik nama pekerja yang hadir dan menerima gelang ini.
          </div>
        </div>

        <!-- Waktu Jam Kerja (Manual: Dari Jam s/d Sampai Jam) -->
        <div class="form-group mb-16">
          <label class="form-label"><b>Waktu Jam Kerja:</b></label>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="flex:1">
              <label style="font-size:11px;color:var(--text-muted);display:block;margin-bottom:3px">Dari Jam:</label>
              <input type="time" id="tugas-jam-mulai" class="form-control" value="08:00" required>
            </div>
            <div style="font-size:13px;font-weight:700;color:var(--text-muted);padding-top:16px">
              s/d
            </div>
            <div style="flex:1">
              <label style="font-size:11px;color:var(--text-muted);display:block;margin-bottom:3px">Sampai Jam:</label>
              <input type="time" id="tugas-jam-selesai" class="form-control" value="17:00" required>
            </div>
          </div>
          <div style="font-size:11px;color:var(--text-muted);margin-top:5px">
            Tentukan manual jam mulai dan jam selesai shift kerja pekerja.
          </div>
        </div>

        <!-- Info Singkat -->
        <div style="background:#FFFBF5;border:1px solid #FED7AA;border-radius:8px;padding:10px 12px;font-size:11.5px;color:var(--text);line-height:1.5">
          ℹ️ <b>Presensi Otomatis:</b> Begitu disimpan, status gelang otomatis diaktifkan dan terhubung ke pemantauan APD CCTV & sensor jatuh IMU.
        </div>

      </div>
      <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-tugaskan-gelang')">Batal</button>
        <button type="submit" class="btn btn-primary">
          <i data-lucide="check"></i> Simpan Presensi
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tes Getar -->
<div class="modal-overlay" id="modal-tes-getar">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">Simulasi Peringatan Getar</span>
      <button class="icon-btn" onclick="closeModal('modal-tes-getar')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <div style="background:var(--cream);padding:12px;border-radius:8px;border:1px solid var(--border);margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
          <span style="font-size:12px;color:var(--text-muted)">ID Gelang:</span>
          <span style="font-size:13px;font-weight:700;color:var(--text)" id="modal-getar-id">-</span>
        </div>
        <div style="display:flex;justify-content:space-between">
          <span style="font-size:12px;color:var(--text-muted)">Pengguna Gelang:</span>
          <span style="font-size:13px;font-weight:600;color:var(--text)" id="modal-getar-pekerja">-</span>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:12px">
        <!-- Pola Getar Tertanam Firmware (Otomatis 5 detik hidup, 5 detik mati berulang) -->
        <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:12px">
          <div style="font-size:11.5px;color:var(--text-muted);margin-bottom:6px">Pola Getaran Tertanam Firmware ESP32-C3:</div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span class="badge badge-orange" style="font-size:11.5px;font-weight:700;padding:4px 10px">
              <i data-lucide="activity" style="width:13px;height:13px;display:inline;margin-right:3px"></i> Siklus Otomatis
            </span>
            <span style="font-size:12.5px;font-weight:700;color:var(--text)">5 Detik Hidup — 5 Detik Mati (Berulang)</span>
          </div>
          <div style="font-size:11px;color:var(--text-muted);margin-top:6px;line-height:1.4">
            Perangkat gelang diprogram bergetar selama 5 detik, jeda 5 detik, dan berulang secara kontinyu hingga pekerja melengkapi APD.
          </div>
        </div>
      </div>

      <div style="background:#FFF7ED;border:1px solid #FFEDD5;border-radius:8px;padding:10px 12px;font-size:11.5px;color:var(--orange-dark);line-height:1.4">
        ⚠️ <b>Catatan Demo:</b> Tindakan ini memvisualisasikan pengiriman sinyal getar ke aktuator motor getar V919 pada gelang. Tidak ada sinyal fisik yang dikirimkan ke hardware secara langsung pada mode ini.
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeModal('modal-tes-getar')">Batal</button>
      <button type="button" class="btn btn-primary" onclick="jalankanSimulasiGetar()">
        <i data-lucide="zap"></i> Simulasikan Getaran
      </button>
    </div>
  </div>
</div>

<!-- Modal Detail Gelang -->
<div class="modal-overlay" id="modal-detail-gelang">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">Detail Perangkat Gelang</span>
      <button class="icon-btn" onclick="closeModal('modal-detail-gelang')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="detail-gelang-body">
      <!-- Diisi oleh JS -->
    </div>
    <div class="modal-footer" id="detail-gelang-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-detail-gelang')">Tutup</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
let targetGelangId = null;

async function initPage() {
  try { await SIGAPState.loadAll(); } catch (e) { /* pesan error sudah ditampilkan */ }
  renderGelangCards();
  renderStatsSummary();

  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('modal') === 'absen') {
    setTimeout(() => {
      bukaModalTugaskanGelang(urlParams.get('gelang') || null);
    }, 250);
  }
}

function renderStatsSummary() {
  const gelangData = SIGAPState.getGelang();
  const total = gelangData.length;
  const aktif = gelangData.filter(g => g.status === 'Aktif').length;
  const tersedia = total - aktif;

  const elTotal = document.getElementById('count-total-gelang');
  const elAktif = document.getElementById('count-gelang-aktif');
  const elTersedia = document.getElementById('count-gelang-tersedia');

  if (elTotal) elTotal.textContent = total;
  if (elAktif) elAktif.textContent = aktif;
  if (elTersedia) elTersedia.textContent = tersedia;
}

function renderGelangCards() {
  const container = document.getElementById('gelang-cards-container');
  if (!container) return;

  const gelangData = SIGAPState.getGelang();
  const pekerjaData = SIGAPState.getPekerja();

  renderStatsSummary();

  container.innerHTML = gelangData.map(g => {
    const p = pekerjaData.find(x => x.id === g.pekerja);
    const isAktif = g.status === 'Aktif';
    const statusClass = isAktif ? 'badge-green' : 'badge-gray';
    const dotClass = isAktif ? 'aktif' : 'tidak-aktif';
    const statusText = isAktif ? 'Aktif' : 'Tidak Aktif';
    const jamKerjaText = g.jamKerja || '08:00 - 17:00 WIB';

    return `
      <div class="gelang-card" data-gelang="${g.id}">
        <div class="gelang-card-header">
          <div class="gelang-icon-wrap">
            <i data-lucide="watch"></i>
          </div>
          <span class="badge ${statusClass}">
            <span class="status-dot ${dotClass}"></span>
            ${statusText}
          </span>
        </div>

        <div class="gelang-id">${g.id}</div>
        
        <!-- Info Pekerja & Jam Kerja -->
        ${p ? `
          <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:10px 12px;margin:12px 0">
            <div style="font-size:10px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px">Pekerja Pengguna</div>
            <div style="font-size:14px;font-weight:700;color:var(--text);display:flex;align-items:center;gap:6px;margin:2px 0">
              <i data-lucide="user" style="width:14px;height:14px;color:var(--orange)"></i>
              <span>${p.nama}</span>
            </div>
            <div style="margin-top:6px;font-size:11.5px;color:var(--text-muted);padding-top:5px;border-top:1px dashed var(--border);display:flex;align-items:center;gap:5px">
              <i data-lucide="clock" style="width:13px;height:13px;color:var(--orange)"></i>
              <span>Jam Kerja: <b style="color:var(--text)">${jamKerjaText}</b></span>
            </div>
          </div>
        ` : `
          <div style="background:#F8FAFC;border:1px dashed var(--border);border-radius:8px;padding:14px 12px;margin:12px 0;text-align:center">
            <div style="font-size:11px;color:var(--text-muted);margin-bottom:2px">Belum Ada Pekerja</div>
            <div style="font-size:12.5px;font-weight:700;color:var(--text)">Gelang Belum Terpakai</div>
          </div>
        `}

        <!-- Aksi Tombol -->
        <div class="gelang-actions" style="margin-top:14px;display:flex;flex-direction:column;gap:8px">
          <div style="display:flex;gap:8px">
            <button class="btn btn-secondary btn-sm" style="flex:1" onclick="bukaModalTugaskanGelang('${g.id}')" title="Presensi / ubah pekerja untuk gelang ini">
              <i data-lucide="user-check"></i> ${p ? 'Ganti Pekerja' : 'Absenkan'}
            </button>
            <button class="btn btn-primary btn-sm" style="flex:1" onclick="bukaModalTesGetar('${g.id}', '${p ? p.nama : 'Pekerja'}')">
              <i data-lucide="zap"></i> Tes Getar
            </button>
          </div>
          <div style="display:flex;gap:8px">
            <button class="btn btn-secondary btn-sm" style="flex:1;font-size:11px;padding:5px 8px;color:var(--text-muted)" onclick="bukaDetailGelang('${g.id}')">
              <i data-lucide="info"></i> Detail
            </button>
            ${p ? `
              <button class="btn btn-secondary btn-sm" style="flex:1;font-size:11px;padding:5px 8px;color:#DC2626;border-color:#FCA5A5" onclick="konfirmasiLepasGelang('${g.id}', '${p.nama}')" title="Selesai Shift / Kembalikan Gelang ke Pos K3">
                <i data-lucide="log-out"></i> Lepas
              </button>
            ` : ''}
          </div>
        </div>
      </div>
    `;
  }).join('');

  if (typeof lucide !== 'undefined') lucide.createIcons();
}

function bukaModalTugaskanGelang(preselectedGelangId = null) {
  const gelangData = SIGAPState.getGelang();
  const pekerjaData = SIGAPState.getPekerja();

  // Populate Dropdown Gelang
  const selectGelang = document.getElementById('tugas-gelang-id');
  selectGelang.innerHTML = gelangData.map(g => {
    const p = pekerjaData.find(x => x.id === g.pekerja);
    const infoP = p ? `(${p.nama})` : '[Belum Terpakai]';
    return `<option value="${g.id}">${g.id} — ${infoP}</option>`;
  }).join('') + `<option value="__NEW__">+ Daftarkan ID Gelang Baru...</option>`;

  if (preselectedGelangId && gelangData.some(g => g.id === preselectedGelangId)) {
    selectGelang.value = preselectedGelangId;
  } else if (gelangData.length > 0) {
    selectGelang.value = gelangData[0].id;
  }
  onSelectGelangChange();

  // Populate Datalist Pekerja Terdaftar
  const datalist = document.getElementById('datalist-pekerja');
  datalist.innerHTML = pekerjaData.map(p => `<option value="${p.nama}">${p.divisi}</option>`).join('');

  // Sinkronkan data pekerja dan jam kerja sesuai gelang yang dipilih
  const currentGelang = gelangData.find(g => g.id === selectGelang.value);
  const inputNama = document.getElementById('tugas-nama-pekerja');
  const inputMulai = document.getElementById('tugas-jam-mulai');
  const inputSelesai = document.getElementById('tugas-jam-selesai');

  if (currentGelang && currentGelang.pekerja) {
    const p = pekerjaData.find(x => x.id === currentGelang.pekerja);
    inputNama.value = p ? p.nama : '';
    if (currentGelang.jamKerja) {
      const parts = currentGelang.jamKerja.replace(' WIB', '').split('-');
      if (parts.length === 2) {
        inputMulai.value = parts[0].trim();
        inputSelesai.value = parts[1].trim();
      } else {
        inputMulai.value = '08:00';
        inputSelesai.value = '17:00';
      }
    } else {
      inputMulai.value = '08:00';
      inputSelesai.value = '17:00';
    }
  } else {
    inputNama.value = '';
    inputMulai.value = '08:00';
    inputSelesai.value = '17:00';
  }

  openModal('modal-tugaskan-gelang');
  setTimeout(() => inputNama.focus(), 200);
}

function onSelectGelangChange() {
  const val = document.getElementById('tugas-gelang-id').value;
  const wrapperBaru = document.getElementById('wrapper-gelang-baru');
  if (val === '__NEW__') {
    wrapperBaru.style.display = 'block';
    document.getElementById('tugas-gelang-baru-id').focus();
  } else {
    wrapperBaru.style.display = 'none';
    const gelangData = SIGAPState.getGelang();
    const g = gelangData.find(x => x.id === val);
    const pekerjaData = SIGAPState.getPekerja();
    if (g && g.pekerja) {
      const p = pekerjaData.find(x => x.id === g.pekerja);
      if (p) document.getElementById('tugas-nama-pekerja').value = p.nama;
      if (g.jamKerja) {
        const parts = g.jamKerja.replace(' WIB', '').split('-');
        if (parts.length === 2) {
          document.getElementById('tugas-jam-mulai').value = parts[0].trim();
          document.getElementById('tugas-jam-selesai').value = parts[1].trim();
        }
      }
    }
  }
}

function simpanPenugasanGelang(e) {
  e.preventDefault();

  let gelangId = document.getElementById('tugas-gelang-id').value;
  if (gelangId === '__NEW__') {
    const customId = document.getElementById('tugas-gelang-baru-id').value.trim();
    if (!customId) {
      alert('Silakan masukkan ID Gelang baru, misalnya: PROTECT-006');
      return;
    }
    gelangId = customId.toUpperCase();
  }

  const namaPekerja = document.getElementById('tugas-nama-pekerja').value.trim();
  if (!namaPekerja) {
    alert('Silakan masukkan nama pekerja.');
    return;
  }

  const jamMulai = document.getElementById('tugas-jam-mulai').value || '08:00';
  const jamSelesai = document.getElementById('tugas-jam-selesai').value || '17:00';
  const jamKerja = `${jamMulai} - ${jamSelesai} WIB`;

  // Cari apakah pekerja sudah ada di database, jika belum buatkan baru secara otomatis
  let pekerja = SIGAPState.getPekerja().find(p => p.nama.toLowerCase() === namaPekerja.toLowerCase());
  let pekerjaId = null;

  if (pekerja) {
    pekerjaId = pekerja.id;
  } else {
    // Daftarkan pekerja baru secara otomatis
    pekerjaId = SIGAPState.generateId ? SIGAPState.generateId('WRK') : 'WRK-' + String(Date.now()).slice(-3);
    pekerja = {
      id: pekerjaId,
      nama: namaPekerja,
      divisi: 'Konstruksi',
      gelang: gelangId,
      status: 'Aktif',
      jamKerja: jamKerja,
      foto: null
    };
    SIGAPState.addPekerja(pekerja);
  }

  // Simpan penugasan gelang dan jam kerjanya
  SIGAPState.assignGelang(gelangId, pekerjaId, 'Aktif', null, jamKerja);

  closeModal('modal-tugaskan-gelang');

  // Tampilkan notifikasi toast
  if (window.SIGAPSimulator && SIGAPSimulator.showToast) {
    SIGAPSimulator.showToast(`✅ Presensi Disimpan: ${namaPekerja} • ${gelangId} (${jamKerja})`, 'sukses');
  }

  renderGelangCards();

  // Berikan efek highlight pada kartu yang baru diubah
  setTimeout(() => {
    const card = document.querySelector(`[data-gelang="${gelangId}"]`);
    if (card) {
      card.style.borderColor = 'var(--orange)';
      card.style.boxShadow = '0 0 0 3px rgba(249, 115, 22, 0.25)';
      setTimeout(() => {
        card.style.borderColor = '';
        card.style.boxShadow = '';
      }, 2500);
    }
  }, 100);
}

function konfirmasiLepasGelang(gelangId, namaPekerja) {
  if (confirm(`Pekerja ${namaPekerja} selesai shift?\nLepas gelang ${gelangId} dan kembalikan ke Pos K3?`)) {
    SIGAPState.unassignGelang(gelangId);
    if (window.SIGAPSimulator && SIGAPSimulator.showToast) {
      SIGAPSimulator.showToast(`Gelang ${gelangId} dikembalikan ke Pos K3 (Selesai Shift).`, 'info');
    }
    renderGelangCards();
  }
}

function bukaModalTesGetar(gelangId, namaPekerja) {
  targetGelangId = gelangId;
  document.getElementById('modal-getar-id').textContent = gelangId;
  document.getElementById('modal-getar-pekerja').textContent = namaPekerja;
  openModal('modal-tes-getar');
}

function jalankanSimulasiGetar() {
  if (!targetGelangId) return;
  closeModal('modal-tes-getar');

  const pola = '5 Detik Hidup — 5 Detik Mati (Berulang)';
  SIGAPSimulator.simulasiTesGetar(targetGelangId, pola);

  // Animasi visual pada kartu gelang terkait
  const card = document.querySelector(`[data-gelang="${targetGelangId}"]`);
  if (card) {
    card.classList.add('gelang-vibrate');
    setTimeout(() => {
      card.classList.remove('gelang-vibrate');
    }, 2000);
  }
}

function bukaDetailGelang(gelangId) {
  const gelangData = SIGAPState.getGelang();
  const g = gelangData.find(x => x.id === gelangId);
  if (!g) return;

  const pekerjaData = SIGAPState.getPekerja();
  const p = pekerjaData.find(x => x.id === g.pekerja);

  const container = document.getElementById('detail-gelang-body');
  container.innerHTML = `
    <div style="display:flex;align-items:center;gap:14px;padding-bottom:14px;border-bottom:1px solid var(--border);margin-bottom:14px">
      <div class="gelang-icon-wrap" style="width:48px;height:48px">
        <i data-lucide="watch"></i>
      </div>
      <div>
        <div style="font-size:16px;font-weight:700;color:var(--text)">${g.id}</div>
        <div style="font-size:12px;color:var(--text-muted)">ESP32-C3 SuperMini Smartband K3</div>
      </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px">
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--border)">
        <span style="color:var(--text-muted)">Status Perangkat:</span>
        <span class="badge ${g.status === 'Aktif' ? 'badge-green' : 'badge-gray'}">${g.status}</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--border)">
        <span style="color:var(--text-muted)">Pekerja Penanggung Jawab:</span>
        <span style="font-weight:600;color:var(--text)">${p ? p.nama + ' (' + p.id + ')' : '<i style="color:var(--text-muted)">Belum ditugaskan (Tersedia)</i>'}</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--border)">
        <span style="color:var(--text-muted)">Waktu Jam Kerja:</span>
        <span style="font-weight:600;color:var(--text)">${g.jamKerja || g.aktivitasTerakhir || '08:00 - 17:00 WIB'}</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--border)">
        <span style="color:var(--text-muted)">Protokol Komunikasi:</span>
        <span style="font-weight:600;color:var(--text)">MQTT over WiFi (ESP32-C3)</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--border)">
        <span style="color:var(--text-muted)">Baterai Perangkat:</span>
        <span style="font-weight:600;color:var(--text)">${g.battery || 85}% (Estimasi 14 Jam Kerja)</span>
      </div>
    </div>

    <div style="background:var(--cream);padding:10px 12px;border-radius:8px;border:1px solid var(--border);font-size:11.5px;color:var(--text-muted)">
      💡 <b>Spesifikasi K3:</b> Dilengkapi sensor IMU GY-521 (akselerometer & giroskop) untuk deteksi jatuh pekerja dan motor getar V919 untuk peringatan personal APD tidak lengkap.
    </div>
  `;

  const footer = document.getElementById('detail-gelang-footer');
  footer.innerHTML = `
    <button class="btn btn-secondary" onclick="closeModal('modal-detail-gelang')">Tutup</button>
    <button class="btn btn-primary" onclick="closeModal('modal-detail-gelang');bukaModalTugaskanGelang('${g.id}')">
      <i data-lucide="edit-3"></i> Ubah Presensi
    </button>
  `;

  openModal('modal-detail-gelang');
}

function updateTabelGelang() {
  renderGelangCards();
}
</script>
