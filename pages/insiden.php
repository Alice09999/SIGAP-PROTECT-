<?php
$page = 'insiden';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content" id="main-content">
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<div class="page-content page-enter">
  
  <!-- Page Header -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Peringatan & Insiden Keselamatan</h2>
      <p class="page-sub">Monitoring kejadian darurat, pelanggaran APD, dan dugaan jatuh</p>
    </div>
    <div class="page-header-right">
      <span class="badge badge-orange" style="font-size:11px;padding:5px 12px">
        <span style="width:6px;height:6px;border-radius:50%;background:var(--orange);display:inline-block;margin-right:4px;animation:pulse 2s infinite"></span>
        Data Simulasi Demo
      </span>
      <button class="btn btn-secondary btn-sm" onclick="toggleDemoPanel()">
        <i data-lucide="play-circle"></i> Pemicu Demo
      </button>
    </div>
  </div>

  <!-- Filter Bar -->
  <div class="card mb-16" style="padding:14px 18px">
    <div class="filter-bar" style="justify-content:space-between">
      <div style="display:flex;gap:12px;flex:1;max-width:680px;flex-wrap:wrap">
        <div class="search-box" style="flex:1;min-width:200px">
          <span class="search-icon"><i data-lucide="search"></i></span>
          <input type="text" id="cari-insiden" class="form-control" placeholder="Cari insiden, pekerja, ID..." oninput="filterInsiden()">
        </div>
        <select id="filter-jenis" class="form-control" style="width:170px" onchange="filterInsiden()">
          <option value="">Semua Jenis</option>
          <option value="Pelanggaran APD">Pelanggaran APD</option>
          <option value="Dugaan Jatuh">Dugaan Jatuh</option>
          <option value="SOS">SOS Darurat</option>
          <option value="Perangkat Offline">Perangkat Offline</option>
        </select>
        <select id="filter-status" class="form-control" style="width:160px" onchange="filterInsiden()">
          <option value="">Semua Status</option>
          <option value="Baru">Baru</option>
          <option value="Perlu Verifikasi">Perlu Verifikasi</option>
          <option value="Diproses">Diproses</option>
          <option value="Selesai">Selesai</option>
          <option value="Alarm Palsu">Alarm Palsu</option>
        </select>
      </div>
      <div style="font-size:12px;color:var(--text-muted)">
        Total Insiden: <b id="insiden-count" style="color:var(--text)">0</b>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="card">
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>ID / Waktu</th>
            <th>Pekerja</th>
            <th>Jenis Insiden</th>
            <th>Prioritas</th>
            <th>Sumber Deteksi</th>
            <th>Status</th>
            <th style="text-align:right">Aksi</th>
          </tr>
        </thead>
        <tbody id="insiden-table-body">
          <!-- Rendered by JS -->
        </tbody>
      </table>
    </div>
  </div>

</div><!-- /page-content -->
</div><!-- /main-content -->

<!-- Modal Detail & Tangani Insiden -->
<div class="modal-overlay" id="modal-detail-insiden">
  <div class="modal-box" style="max-width:540px">
    <div class="modal-header">
      <span class="modal-title" id="modal-insiden-title">Detail & Penanganan Insiden</span>
      <button class="icon-btn" onclick="closeModal('modal-detail-insiden')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="modal-insiden-body">
      <!-- Diisi oleh JS -->
    </div>
    <div class="modal-footer" id="modal-insiden-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-detail-insiden')">Tutup</button>
      <button class="btn btn-primary" id="btn-simpan-status-insiden" onclick="simpanStatusInsiden()">Simpan Penanganan</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
let currentInsidenId = null;

async function initPage() {
  try { await SIGAPState.loadAll(); } catch (e) { /* pesan error sudah ditampilkan */ }
  renderTabelInsiden();
  periksaHighlightUrl();
}

function periksaHighlightUrl() {
  const urlParams = new URLSearchParams(window.location.search);
  const highlightId = urlParams.get('highlight');
  if (highlightId) {
    setTimeout(() => {
      bukaDetailInsiden(highlightId);
    }, 300);
  }
}

function renderTabelInsiden() {
  const tbody = document.getElementById('insiden-table-body');
  if (!tbody) return;

  const q = (document.getElementById('cari-insiden').value || '').toLowerCase().trim();
  const jns = document.getElementById('filter-jenis').value;
  const stat = document.getElementById('filter-status').value;

  const insidenData = SIGAPState.getInsiden();

  const data = insidenData.filter(i => {
    const p = getPekerjaById(i.pekerjaId);
    const namaP = p ? p.nama.toLowerCase() : '';
    const matchQ = !q || i.id.toLowerCase().includes(q) || i.jenis.toLowerCase().includes(q) || namaP.includes(q) || (i.keterangan || '').toLowerCase().includes(q);
    const matchJns = !jns || i.jenis === jns;
    const matchStat = !stat || i.status === stat;
    return matchQ && matchJns && matchStat;
  });

  document.getElementById('insiden-count').textContent = data.length;

  if (data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:36px;color:var(--text-muted)">Tidak ada catatan insiden yang sesuai filter</td></tr>`;
    return;
  }

  tbody.innerHTML = data.map(i => {
    const p = getPekerjaById(i.pekerjaId);
    const isNew = i.status === 'Baru';
    return `
      <tr style="${isNew ? 'background:#FFF8F3;' : ''}">
        <td>
          <div style="font-weight:700;color:var(--text)">${i.id}</div>
          <div style="font-size:11px;color:var(--text-muted)">${i.waktu}</div>
        </td>
        <td>
          <div style="font-weight:600;color:var(--text)">${p ? p.nama : i.pekerjaId}</div>
          <div style="font-size:11px;color:var(--text-muted)">Divisi: ${p ? p.divisi : '-'}</div>
        </td>
        <td>${getJenisBadge(i.jenis)}</td>
        <td>${getPrioritasBadge(i.prioritas)}</td>
        <td>
          <span style="font-family:monospace;font-size:12px;background:var(--cream);padding:2px 6px;border-radius:4px;border:1px solid var(--border)">
            ${i.sumber}
          </span>
        </td>
        <td>${getStatusBadge(i.status)}</td>
        <td style="text-align:right">
          <div style="display:inline-flex;gap:6px">
            <button class="btn btn-secondary btn-sm" onclick="bukaDetailInsiden('${i.id}')" title="Kelola Insiden">
              <i data-lucide="edit"></i> Tangani
            </button>
            ${i.status !== 'Selesai' ? `
              <button class="btn btn-primary btn-sm" onclick="selesaikanCepat('${i.id}')" title="Selesaikan Langsung">
                <i data-lucide="check"></i> Selesai
              </button>
            ` : ''}
          </div>
        </td>
      </tr>
    `;
  }).join('');

  if (typeof lucide !== 'undefined') lucide.createIcons();
}

function filterInsiden() {
  renderTabelInsiden();
}

function bukaDetailInsiden(id) {
  const insiden = SIGAPState.getInsiden().find(x => x.id === id);
  if (!insiden) return;
  currentInsidenId = id;

  const p = getPekerjaById(insiden.pekerjaId);
  const container = document.getElementById('modal-insiden-body');

  container.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:12px;border-bottom:1px solid var(--border);margin-bottom:14px">
      <div>
        <div style="font-size:16px;font-weight:800;color:var(--text)">${insiden.jenis}</div>
        <div style="font-size:12px;color:var(--text-muted)">ID: ${insiden.id} • ${insiden.waktu}</div>
      </div>
      <div>
        ${getPrioritasBadge(insiden.prioritas)}
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
      <div style="background:var(--cream);padding:8px 10px;border-radius:6px;border:1px solid var(--border);font-size:12px">
        <span style="color:var(--text-muted)">Pekerja Terkait:</span>
        <div style="font-weight:700;color:var(--text);margin-top:2px">${p ? p.nama : insiden.pekerjaId}</div>
      </div>
      <div style="background:var(--cream);padding:8px 10px;border-radius:6px;border:1px solid var(--border);font-size:12px">
        <span style="color:var(--text-muted)">Sumber Deteksi:</span>
        <div style="font-weight:700;color:var(--text);margin-top:2px">${insiden.sumber}</div>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Keterangan Deteksi</label>
      <div style="font-size:13px;color:var(--text);background:var(--white);border:1px solid var(--border);padding:10px;border-radius:6px">
        ${insiden.keterangan || 'Tidak ada deskripsi rinci.'}
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Ubah Status Insiden</label>
      <select id="edit-insiden-status" class="form-control">
        <option value="Baru" ${insiden.status === 'Baru' ? 'selected' : ''}>Baru</option>
        <option value="Perlu Verifikasi" ${insiden.status === 'Perlu Verifikasi' ? 'selected' : ''}>Perlu Verifikasi</option>
        <option value="Diproses" ${insiden.status === 'Diproses' ? 'selected' : ''}>Diproses</option>
        <option value="Selesai" ${insiden.status === 'Selesai' ? 'selected' : ''}>Selesai</option>
        <option value="Alarm Palsu" ${insiden.status === 'Alarm Palsu' ? 'selected' : ''}>Alarm Palsu</option>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label">Catatan Pengawas K3</label>
      <textarea id="edit-insiden-catatan" class="form-control" rows="3" placeholder="Tuliskan tindakan koreksi atau catatan verifikasi lapangan...">${insiden.catatan || ''}</textarea>
    </div>
  `;

  openModal('modal-detail-insiden');
}

function simpanStatusInsiden() {
  if (!currentInsidenId) return;
  const status = document.getElementById('edit-insiden-status').value;
  const catatan = document.getElementById('edit-insiden-catatan').value.trim();

  SIGAPState.updateInsiden(currentInsidenId, { status, catatan });

  SIGAPSimulator.showToast(`Status insiden ${currentInsidenId} diubah menjadi "${status}"`, 'sukses');
  SIGAPSimulator.tambahRiwayat('Insiden', `Insiden ${currentInsidenId} ditangani`, `Status: ${status} — Catatan: ${catatan || 'N/A'}`, 'Pengawas K3');

  closeModal('modal-detail-insiden');
  renderTabelInsiden();
}

function selesaikanCepat(id) {
  SIGAPState.updateInsiden(id, { status: 'Selesai', catatan: 'Ditandai selesai langsung oleh pengawas.' });
  SIGAPSimulator.showToast(`Insiden ${id} telah ditandai Selesai`, 'sukses');
  SIGAPSimulator.tambahRiwayat('Insiden', `Insiden ${id} diselesaikan`, `Ditandai selesai cepat`, 'Pengawas K3');
  renderTabelInsiden();
}
</script>
