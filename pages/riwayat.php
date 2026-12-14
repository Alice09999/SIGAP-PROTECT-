<?php
$page = 'riwayat';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content" id="main-content">
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<div class="page-content page-enter">
  
  <!-- Page Header -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Riwayat Aktivitas Sistem</h2>
      <p class="page-sub">Catatan audit kejadian, pemicu sensor, deteksi CCTV, dan respons pengawas</p>
    </div>
    <div class="page-header-right">
      <button class="btn btn-secondary btn-sm" onclick="eksporCSV()">
        <i data-lucide="download"></i> Unduh CSV
      </button>
    </div>
  </div>

  <!-- Filter Bar -->
  <div class="card mb-16" style="padding:14px 18px">
    <div class="filter-bar" style="justify-content:space-between">
      <div style="display:flex;gap:12px;flex:1;max-width:680px;flex-wrap:wrap">
        <div class="search-box" style="flex:1;min-width:200px">
          <span class="search-icon"><i data-lucide="search"></i></span>
          <input type="text" id="cari-riwayat" class="form-control" placeholder="Cari aktivitas, log, keterangan..." oninput="filterRiwayat()">
        </div>
        <select id="filter-kategori" class="form-control" style="width:160px" onchange="filterRiwayat()">
          <option value="">Semua Kategori</option>
          <option value="Insiden">Insiden</option>
          <option value="Gelang">Gelang</option>
          <option value="Sistem">Sistem</option>
          <option value="Pekerja">Pekerja</option>
          <option value="CCTV & Gelang">CCTV & Gelang</option>
        </select>
      </div>
      <div style="font-size:12px;color:var(--text-muted)">
        Total Log: <b id="riwayat-count" style="color:var(--text)">0</b> baris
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
            <th>Kategori</th>
            <th>Aktivitas</th>
            <th>Detail & Catatan</th>
            <th>Pengguna / Pemicu</th>
            <th style="text-align:right">Detail</th>
          </tr>
        </thead>
        <tbody id="riwayat-table-body">
          <!-- Rendered by JS -->
        </tbody>
      </table>
    </div>
  </div>

</div><!-- /page-content -->
</div><!-- /main-content -->

<!-- Modal Detail Riwayat -->
<div class="modal-overlay" id="modal-detail-riwayat">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-header">
      <span class="modal-title">Detail Log Aktivitas</span>
      <button class="icon-btn" onclick="closeModal('modal-detail-riwayat')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="modal-riwayat-body">
      <!-- Diisi oleh JS -->
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-detail-riwayat')">Tutup</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
async function initPage() {
  try { await SIGAPState.loadAll(); } catch (e) { /* pesan error sudah ditampilkan */ }
  renderTabelRiwayat();
}

function renderTabelRiwayat() {
  const tbody = document.getElementById('riwayat-table-body');
  if (!tbody) return;

  const q = (document.getElementById('cari-riwayat').value || '').toLowerCase().trim();
  const kat = document.getElementById('filter-kategori').value;

  const logs = SIGAPState.getRiwayat();

  const data = logs.filter(r => {
    const matchQ = !q || r.id.toLowerCase().includes(q) || r.aktivitas.toLowerCase().includes(q) || (r.detail || '').toLowerCase().includes(q) || (r.user || '').toLowerCase().includes(q);
    const matchKat = !kat || r.kategori === kat;
    return matchQ && matchKat;
  });

  document.getElementById('riwayat-count').textContent = data.length;

  if (data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:36px;color:var(--text-muted)">Tidak ada catatan riwayat yang sesuai filter</td></tr>`;
    return;
  }

  const badgeMap = {
    'Insiden': 'badge-red',
    'Gelang': 'badge-green',
    'Sistem': 'badge-orange',
    'Pekerja': 'badge-blue',
    'CCTV & Gelang': 'badge-orange',
  };

  tbody.innerHTML = data.map(r => `
    <tr>
      <td>
        <div style="font-weight:700;color:var(--text)">${r.id}</div>
        <div style="font-size:11px;color:var(--text-muted)">${r.waktu}</div>
      </td>
      <td>
        <span class="badge ${badgeMap[r.kategori] || 'badge-gray'}">${r.kategori}</span>
      </td>
      <td>
        <div style="font-weight:600;color:var(--text)">${r.aktivitas}</div>
      </td>
      <td>
        <div style="font-size:12px;color:var(--text-muted)">${r.detail || '-'}</div>
      </td>
      <td>
        <span style="font-size:11.5px;color:var(--text);font-weight:500">${r.user || 'Sistem'}</span>
      </td>
      <td style="text-align:right">
        <button class="btn btn-secondary btn-sm" onclick="bukaDetailLog('${r.id}')" title="Lihat">
          <i data-lucide="eye"></i>
        </button>
      </td>
    </tr>
  `).join('');

  if (typeof lucide !== 'undefined') lucide.createIcons();
}

function filterRiwayat() {
  renderTabelRiwayat();
}

function bukaDetailLog(id) {
  const r = SIGAPState.getRiwayat().find(x => x.id === id);
  if (!r) return;

  const container = document.getElementById('modal-riwayat-body');
  container.innerHTML = `
    <div style="display:flex;flex-direction:column;gap:12px">
      <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:10px">
        <span style="color:var(--text-muted);font-size:12px">ID Entri:</span>
        <span style="font-weight:700;color:var(--text);font-size:13px">${r.id}</span>
      </div>
      <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:10px">
        <span style="color:var(--text-muted);font-size:12px">Waktu Pencatatan:</span>
        <span style="font-weight:600;color:var(--text);font-size:13px">${r.waktu}</span>
      </div>
      <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:10px">
        <span style="color:var(--text-muted);font-size:12px">Kategori:</span>
        <span style="font-weight:600;color:var(--orange);font-size:13px">${r.kategori}</span>
      </div>
      <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:10px">
        <span style="color:var(--text-muted);font-size:12px">Pengguna / Pemicu:</span>
        <span style="font-weight:600;color:var(--text);font-size:13px">${r.user || 'Sistem'}</span>
      </div>
      <div>
        <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">Aktivitas:</div>
        <div style="font-weight:600;color:var(--text);font-size:13.5px">${r.aktivitas}</div>
      </div>
      <div>
        <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">Detail:</div>
        <div style="font-size:12.5px;color:var(--text);background:var(--cream);padding:10px;border-radius:6px;border:1px solid var(--border)">
          ${r.detail || 'Tidak ada detail tambahan.'}
        </div>
      </div>
    </div>
  `;

  openModal('modal-detail-riwayat');
}

function eksporCSV() {
  const logs = SIGAPState.getRiwayat();
  if (logs.length === 0) {
    SIGAPSimulator.showToast('Tidak ada data riwayat untuk diunduh', 'peringatan');
    return;
  }

  const headers = ['ID', 'Waktu', 'Kategori', 'Aktivitas', 'Detail', 'Pengguna'];
  const rows = logs.map(l => [
    `"${l.id}"`,
    `"${l.waktu}"`,
    `"${l.kategori}"`,
    `"${(l.aktivitas || '').replace(/"/g, '""')}"`,
    `"${(l.detail || '').replace(/"/g, '""')}"`,
    `"${l.user || 'Sistem'}"`
  ]);

  const csvContent = [headers.join(','), ...rows.map(e => e.join(','))].join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.setAttribute('href', url);
  link.setAttribute('download', `SIGAP_Riwayat_${new Date().toISOString().slice(0,10)}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);

  SIGAPSimulator.showToast('File CSV riwayat berhasil diunduh', 'sukses');
}
</script>
