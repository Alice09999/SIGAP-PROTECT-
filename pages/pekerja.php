<?php
$page = 'pekerja';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content" id="main-content">
<?php include __DIR__ . '/../includes/topbar.php'; ?>

<div class="page-content page-enter">
  
  <!-- Page Header -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Data Pekerja</h2>
      <p class="page-sub">Kelola identitas dan penugasan gelang pekerja</p>
    </div>
    <div class="page-header-right">
      <button class="btn btn-primary" onclick="bukaModalTambah()">
        <i data-lucide="user-plus"></i> Tambah Pekerja
      </button>
    </div>
  </div>

  <!-- Filter & Search Bar -->
  <div class="card mb-16" style="padding:14px 18px">
    <div class="filter-bar" style="justify-content:space-between">
      <div style="display:flex;gap:12px;flex:1;max-width:560px;flex-wrap:wrap">
        <div class="search-box" style="flex:1;min-width:200px">
          <span class="search-icon"><i data-lucide="search"></i></span>
          <input type="text" id="cari-pekerja" class="form-control" placeholder="Cari nama, ID, atau gelang..." oninput="filterPekerja()">
        </div>
        <select id="filter-divisi" class="form-control" style="width:160px" onchange="filterPekerja()">
          <option value="">Semua Divisi</option>
          <option value="Konstruksi">Konstruksi</option>
          <option value="Produksi">Produksi</option>
          <option value="Maintenance">Maintenance</option>
          <option value="Gudang">Gudang</option>
          <option value="Teknik">Teknik</option>
        </select>
        <select id="filter-status" class="form-control" style="width:140px" onchange="filterPekerja()">
          <option value="">Semua Status</option>
          <option value="Aktif">Aktif</option>
          <option value="Tidak Aktif">Tidak Aktif</option>
        </select>
      </div>
      <div style="font-size:12px;color:var(--text-muted)">
        Total: <b id="pekerja-count" style="color:var(--text)">0</b> pekerja
      </div>
    </div>
  </div>

  <!-- Workers Table -->
  <div class="card">
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama Lengkap</th>
            <th>Divisi</th>
            <th>ID Gelang</th>
            <th>Status</th>
            <th style="text-align:right">Aksi</th>
          </tr>
        </thead>
        <tbody id="pekerja-table-body">
          <!-- Rendered by JS -->
        </tbody>
      </table>
    </div>
  </div>

</div><!-- /page-content -->
</div><!-- /main-content -->

<!-- Modal Tambah / Edit Pekerja -->
<div class="modal-overlay" id="modal-pekerja">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title" id="modal-pekerja-title">Tambah Pekerja</span>
      <button class="icon-btn" onclick="closeModal('modal-pekerja')"><i data-lucide="x"></i></button>
    </div>
    <form id="form-pekerja" onsubmit="simpanPekerja(event)">
      <div class="modal-body">
        <input type="hidden" id="pekerja-id">
        <div class="form-group">
          <label class="form-label">ID Pekerja</label>
          <input type="text" id="input-id" class="form-control" placeholder="WRK-006" required>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" id="input-nama" class="form-control" placeholder="Nama pekerja" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-pekerja')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Detail Pekerja -->
<div class="modal-overlay" id="modal-detail-pekerja">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">Detail Pekerja</span>
      <button class="icon-btn" onclick="closeModal('modal-detail-pekerja')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="detail-pekerja-body">
      <!-- Diisi oleh JS -->
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-detail-pekerja')">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-overlay" id="modal-hapus-pekerja">
  <div class="modal-box" style="max-width:380px">
    <div class="modal-header">
      <span class="modal-title">Hapus Pekerja?</span>
      <button class="icon-btn" onclick="closeModal('modal-hapus-pekerja')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <p id="hapus-pekerja-pesan" style="font-size:13.5px;color:var(--text-muted)">
        Apakah Anda yakin ingin menghapus pekerja ini?
      </p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-hapus-pekerja')">Batal</button>
      <button class="btn btn-danger" id="btn-konfirmasi-hapus">Hapus</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
let pekerjaToDelete = null;

async function initPage() {
  try { await SIGAPState.loadAll(); } catch (e) { /* pesan error sudah ditampilkan */ }
  renderTabelPekerja();
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('modal') === 'tambah') {
    setTimeout(bukaModalTambah, 150);
  }
}

function renderTabelPekerja() {
  const tbody = document.getElementById('pekerja-table-body');
  if (!tbody) return;
  
  const q = (document.getElementById('cari-pekerja').value || '').toLowerCase().trim();
  const div = document.getElementById('filter-divisi').value;
  const stat = document.getElementById('filter-status').value;

  const data = SIGAPState.getPekerja().filter(p => {
    const matchQ = !q || p.id.toLowerCase().includes(q) || p.nama.toLowerCase().includes(q) || (p.gelang && p.gelang.toLowerCase().includes(q));
    const matchDiv = !div || p.divisi === div;
    const matchStat = !stat || p.status === stat;
    return matchQ && matchDiv && matchStat;
  });

  document.getElementById('pekerja-count').textContent = data.length;

  if (data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:36px;color:var(--text-muted)">Tidak ada data pekerja yang sesuai</td></tr>`;
    return;
  }

  tbody.innerHTML = data.map(p => `
    <tr>
      <td><span style="font-weight:700;color:var(--text)">${p.id}</span></td>
      <td>
        <div style="display:flex;align-items:center;gap:10px">
          <div style="width:32px;height:32px;border-radius:50%;background:var(--orange-soft);color:var(--orange-dark);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px">
            ${p.nama.split(' ').map(n=>n[0]).slice(0,2).join('')}
          </div>
          <div>
            <div style="font-weight:600;color:var(--text)">${p.nama}</div>
          </div>
        </div>
      </td>
      <td><span class="badge badge-gray">${p.divisi || '-'}</span></td>
      <td>
        ${p.gelang ? `
          <span style="font-family:monospace;font-weight:600;background:var(--cream);padding:3px 8px;border-radius:6px;border:1px solid var(--border)">
            ${p.gelang}
          </span>
        ` : `<span style="color:var(--text-muted);font-size:12px;font-style:italic">Belum Dipasangkan</span>`}
      </td>
      <td>${getStatusBadge(p.status || 'Aktif')}</td>
      <td style="text-align:right">
        <div style="display:inline-flex;gap:6px">
          <button class="btn btn-secondary btn-sm" onclick="lihatDetailPekerja('${p.id}')" title="Detail">
            <i data-lucide="eye"></i>
          </button>
          <button class="btn btn-secondary btn-sm" onclick="bukaModalEdit('${p.id}')" title="Edit">
            <i data-lucide="edit-3"></i>
          </button>
          <button class="btn btn-danger btn-sm" onclick="konfirmasiHapus('${p.id}', '${p.nama}')" title="Hapus">
            <i data-lucide="trash-2"></i>
          </button>
        </div>
      </td>
    </tr>
  `).join('');

  if (typeof lucide !== 'undefined') lucide.createIcons();
}

function filterPekerja() {
  renderTabelPekerja();
}

function bukaModalTambah() {
  document.getElementById('modal-pekerja-title').textContent = 'Tambah Pekerja Baru';
  document.getElementById('pekerja-id').value = '';
  const newNum = String(SIGAPState.getPekerja().length + 1).padStart(3, '0');
  document.getElementById('input-id').value = 'WRK-' + newNum;
  document.getElementById('input-id').readOnly = false;
  document.getElementById('input-nama').value = '';
  openModal('modal-pekerja');
  setTimeout(() => document.getElementById('input-nama').focus(), 150);
}

function bukaModalEdit(id) {
  const p = getPekerjaById(id);
  if (!p) return;
  document.getElementById('modal-pekerja-title').textContent = 'Edit Data Pekerja';
  document.getElementById('pekerja-id').value = p.id;
  document.getElementById('input-id').value = p.id;
  document.getElementById('input-id').readOnly = true;
  document.getElementById('input-nama').value = p.nama;
  openModal('modal-pekerja');
  setTimeout(() => document.getElementById('input-nama').focus(), 150);
}

function simpanPekerja(e) {
  e.preventDefault();
  const editId = document.getElementById('pekerja-id').value;
  const id = document.getElementById('input-id').value.trim();
  const nama = document.getElementById('input-nama').value.trim();

  if (editId) {
    const existing = getPekerjaById(editId);
    SIGAPState.updatePekerja(editId, { 
      nama,
      divisi: existing?.divisi || '-',
      gelang: existing?.gelang || null,
      status: existing?.status || 'Aktif'
    });
    SIGAPSimulator.showToast('Data pekerja diperbarui (Simulasi)', 'sukses');
    SIGAPSimulator.tambahRiwayat('Pekerja', `Pekerja diperbarui: ${nama}`, `ID: ${editId}`, 'Pengawas K3');
  } else {
    SIGAPState.addPekerja({ 
      id, 
      nama, 
      divisi: '-', 
      gelang: null, 
      status: 'Aktif', 
      foto: null 
    });
    SIGAPSimulator.showToast('Pekerja baru ditambahkan (Simulasi)', 'sukses');
    SIGAPSimulator.tambahRiwayat('Pekerja', `Pekerja baru ditambahkan: ${nama}`, `ID: ${id}`, 'Pengawas K3');
  }

  closeModal('modal-pekerja');
  renderTabelPekerja();
}

function lihatDetailPekerja(id) {
  const p = getPekerjaById(id);
  if (!p) return;
  const g = p.gelang ? getGelangById(p.gelang) : null;
  const insidenPekerja = SIGAPState.getInsiden().filter(i => i.pekerjaId === id);

  const container = document.getElementById('detail-pekerja-body');
  container.innerHTML = `
    <div style="display:flex;align-items:center;gap:16px;padding-bottom:16px;border-bottom:1px solid var(--border);margin-bottom:16px">
      <div style="width:52px;height:52px;border-radius:50%;background:var(--orange);color:white;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700">
        ${p.nama.split(' ').map(n=>n[0]).slice(0,2).join('')}
      </div>
      <div>
        <div style="font-size:16px;font-weight:700;color:var(--text)">${p.nama}</div>
        <div style="font-size:12px;color:var(--text-muted)">ID: ${p.id}${p.divisi && p.divisi !== '-' ? ` • Divisi: ${p.divisi}` : ''}</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
      <div style="background:var(--cream);padding:10px 12px;border-radius:8px;border:1px solid var(--border)">
        <div style="font-size:11px;color:var(--text-muted)">Perangkat Gelang</div>
        <div style="font-size:13px;font-weight:700;color:var(--text);margin-top:2px">${p.gelang || 'Belum Dipasangkan'}</div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">Status: ${g ? g.status : (p.gelang ? 'Tidak terdata' : 'Belum aktif')}</div>
      </div>
      <div style="background:var(--cream);padding:10px 12px;border-radius:8px;border:1px solid var(--border)">
        <div style="font-size:11px;color:var(--text-muted)">Status Pekerja</div>
        <div style="margin-top:4px">${getStatusBadge(p.status || 'Aktif')}</div>
      </div>
    </div>

    <div style="font-size:13px;font-weight:700;margin-bottom:8px;color:var(--text)">Riwayat Insiden Terkait</div>
    <div style="max-height:160px;overflow-y:auto;display:flex;flex-direction:column;gap:6px">
      ${insidenPekerja.length === 0 ? '<div style="font-size:12px;color:var(--text-muted);padding:8px 0">Tidak ada riwayat insiden untuk pekerja ini.</div>' : 
        insidenPekerja.map(i => `
          <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;background:var(--white);border:1px solid var(--border);border-radius:6px">
            <div>
              <span style="font-size:12px;font-weight:600;color:var(--text)">${i.jenis}</span>
              <div style="font-size:10.5px;color:var(--text-muted)">${i.waktu}</div>
            </div>
            ${getStatusBadge(i.status)}
          </div>
        `).join('')
      }
    </div>
  `;

  openModal('modal-detail-pekerja');
}

function konfirmasiHapus(id, nama) {
  pekerjaToDelete = id;
  document.getElementById('hapus-pekerja-pesan').textContent = `Apakah Anda yakin ingin menghapus data pekerja "${nama}" (${id})?`;
  document.getElementById('btn-konfirmasi-hapus').onclick = function() {
    SIGAPState.deletePekerja(pekerjaToDelete);
    SIGAPSimulator.showToast(`Pekerja ${nama} telah dihapus (Simulasi)`, 'sukses');
    SIGAPSimulator.tambahRiwayat('Pekerja', `Pekerja dihapus: ${nama}`, `ID: ${pekerjaToDelete}`, 'Pengawas K3');
    closeModal('modal-hapus-pekerja');
    renderTabelPekerja();
  };
  openModal('modal-hapus-pekerja');
}

initPage();
</script>
