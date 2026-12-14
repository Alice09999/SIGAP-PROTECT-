// app.js — Aplikasi utama SIGAP PROTECT

document.addEventListener('DOMContentLoaded', function() {
  initApp();
});

async function initApp() {
  updateClock();
  setInterval(updateClock, 1000);

  // Muat seluruh data dari database MySQL terlebih dahulu
  try {
    await SIGAPState.loadAll();
  } catch (e) {
    console.error('[SIGAP] Gagal memuat data awal:', e);
  }

  renderNotifDropdown();
  updateBadgeNotif();
  loadUserInfo();
  initPresentationState();
  
  // Tutup dropdown saat klik di luar
  document.addEventListener('click', function(e) {
    if (!e.target.closest('#notif-btn') && !e.target.closest('#notif-dropdown')) {
      const dd = document.getElementById('notif-dropdown');
      if (dd) dd.classList.remove('show');
    }
  });

  // Mobile responsiveness
  checkMobile();
  window.addEventListener('resize', checkMobile);

  // Init page-specific
  if (typeof initPage === 'function') initPage();

  // Inisialisasi auto-polling berkala untuk pembaruan real-time (setiap 4 detik)
  initRealtimePolling();
  
  // Render icons again after dynamic content
  setTimeout(() => {
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }, 100);
}

// ===========================
// REAL-TIME AUTO-POLLING (3-5s)
// ===========================
let _sigapPollingTimer = null;
let _sigapLastStatsSig = '';
let _sigapIsPolling = false;

function initRealtimePolling() {
  if (_sigapPollingTimer) {
    clearInterval(_sigapPollingTimer);
    _sigapPollingTimer = null;
  }

  async function pollRealtimeData() {
    if (_sigapIsPolling) return; // Cegah tumpukan request
    _sigapIsPolling = true;

    try {
      const res = await fetch('/sigap-protect/api/stats.php');
      if (!res.ok) return;
      const json = await res.json().catch(() => null);
      if (json && json.success && json.data) {
        const d = json.data;
        const currentSig = `${d.totalPekerja}|${d.gelangAktif}|${d.pelanggaranAPD}|${d.dugaanJatuh}|${d.sos}|${d.insidenAktif}|${d.insidenTotal}|${d.notifBelumDibaca}|${d.telemetriTotal}|${d.deteksiCctvTotal}|${d.deteksiLatestId || ''}|${d.insidenLatestId || ''}|${d.insidenLastStatus || ''}|${d.kameraLastUpdate || ''}`;

        // Jika terdapat perubahan data di database, muat ulang state aktif
        if (_sigapLastStatsSig !== '' && _sigapLastStatsSig !== currentSig) {
          await SIGAPState.reload();
          if (typeof renderNotifDropdown === 'function') renderNotifDropdown();
          if (typeof updateBadgeNotif === 'function') updateBadgeNotif();
          if (window.SIGAPCctv && typeof SIGAPCctv.loadFromServer === 'function') {
            await SIGAPCctv.loadFromServer();
          }
          if (typeof initChart === 'function') {
            initChart();
          }
          if (typeof lucide !== 'undefined') lucide.createIcons();
        }
        _sigapLastStatsSig = currentSig;

        // Jika sedang di halaman CCTV, sinkronkan data kamera secara berkala
        if (window.SIGAPCctv && typeof SIGAPCctv.loadFromServer === 'function' && window.location.pathname.includes('cctv')) {
          await SIGAPCctv.loadFromServer();
        }
      }
    } catch (err) {
      // Tangani error jaringan secara anggun tanpa memutus timer
      console.warn('[SIGAP Auto-Polling]', err);
    } finally {
      _sigapIsPolling = false;
    }
  }

  // Interval polling: 4000 ms (4 detik, sesuai rentang 3-5 detik)
  _sigapPollingTimer = setInterval(pollRealtimeData, 4000);
}

// ===========================
// CLOCK
// ===========================
function updateClock() {
  const now = new Date();
  const timeEl = document.getElementById('topbar-clock');
  const dateEl = document.getElementById('topbar-date');
  if (timeEl) {
    timeEl.textContent = now.toLocaleTimeString('id-ID', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
  }
  if (dateEl) {
    dateEl.textContent = now.toLocaleDateString('id-ID', {weekday:'short',day:'numeric',month:'short'});
  }
}

// ===========================
// SIDEBAR
// ===========================
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const main = document.querySelector('.main-content');
  const toggleText = document.querySelector('.sidebar-toggle .nav-text');
  
  sidebar.classList.toggle('collapsed');
  main.classList.toggle('sidebar-collapsed');
  
  if (sidebar.classList.contains('collapsed')) {
    if (toggleText) toggleText.textContent = 'Perluas';
  } else {
    if (toggleText) toggleText.textContent = 'Perkecil';
  }
  
  localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
}

function openMobileSidebar() {
  document.getElementById('sidebar').classList.add('mobile-open');
  document.getElementById('sidebar-backdrop').classList.add('show');
}

function closeMobileSidebar() {
  document.getElementById('sidebar').classList.remove('mobile-open');
  document.getElementById('sidebar-backdrop').classList.remove('show');
}

function checkMobile() {
  const mobileBtn = document.getElementById('mobile-menu-btn');
  if (window.innerWidth <= 768) {
    if (mobileBtn) mobileBtn.style.display = 'flex';
  } else {
    if (mobileBtn) mobileBtn.style.display = 'none';
    closeMobileSidebar();
    // Restore sidebar state from localStorage
    const isCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
    const sidebar = document.getElementById('sidebar');
    const main = document.querySelector('.main-content');
    if (sidebar && isCollapsed) {
      sidebar.classList.add('collapsed');
      if (main) main.classList.add('sidebar-collapsed');
    }
  }
}

// ===========================
// NOTIFIKASI
// ===========================
function toggleNotifDropdown() {
  const dd = document.getElementById('notif-dropdown');
  if (!dd) return;
  dd.classList.toggle('show');
  renderNotifDropdown();
}

function renderNotifDropdown() {
  const list = document.getElementById('notif-list');
  if (!list) return;
  const notifs = SIGAPState.getNotifikasi();
  if (!notifs || notifs.length === 0) {
    list.innerHTML = '<div class="empty-state" style="padding:20px"><p style="font-size:12px">Tidak ada notifikasi</p></div>';
    return;
  }
  
  list.innerHTML = notifs.slice(0, 8).map(n => {
    const dotClass = n.dibaca ? 'read' : (n.jenis || 'info');
    const unreadClass = !n.dibaca ? 'unread' : '';
    return `<div class="notif-item ${unreadClass}" onclick="klikNotif('${n.id}', '${n.insidenId || ''}')">
      <span class="notif-dot ${dotClass}"></span>
      <div class="notif-content">
        <div class="notif-judul">${n.judul || '-'}</div>
        <div class="notif-pesan">${n.pesan || ''}</div>
        <div class="notif-waktu">${n.waktu || ''}</div>
      </div>
    </div>`;
  }).join('');
  
  updateBadgeNotif();
}

function updateBadgeNotif() {
  const badge = document.getElementById('notif-badge');
  if (!badge) return;
  const jumlah = SIGAPState.getStats().notifBelumDibaca;
  badge.textContent = jumlah;
  badge.style.display = jumlah > 0 ? 'flex' : 'none';
}

function klikNotif(id, insidenId) {
  SIGAPState.tandaiDibaca(id);
  renderNotifDropdown();
  if (insidenId) {
    window.location.href = '/sigap-protect/pages/insiden.php?highlight=' + insidenId;
  }
}

function tandaiSemuaDibaca() {
  SIGAPState.tandaiSemuaDibaca();
  renderNotifDropdown();
  if (typeof SIGAPSimulator !== 'undefined') SIGAPSimulator.updateBadgeNotif();
}

// ===========================
// USER INFO
// ===========================
function loadUserInfo() {
  const pref = SIGAPState.getPengaturan();
  if (!pref) return;
  const nameEl = document.getElementById('user-name-display');
  const initEl = document.getElementById('user-avatar-initials');
  if (nameEl) nameEl.textContent = pref.namaPengawas || 'Pengawas K3';
  if (initEl) {
    const parts = (pref.namaPengawas || 'PK').split(' ');
    initEl.textContent = (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase();
  }
}

// ===========================
// MODAL
// ===========================
function openModal(id) {
  const m = document.getElementById(id);
  if (m) {
    m.classList.add('show');
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('show');
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('show');
  }
});

// ===========================
// DEMO PANEL
// ===========================
function toggleDemoPanel() {
  const panel = document.getElementById('demo-panel');
  if (panel) {
    panel.classList.toggle('show');
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }
}

function confirmResetDemo() {
  openModal('modal-reset');
}

// Demo actions
function demoAPD() {
  const pekerja = SIGAPState.getPekerja().filter(p => p.status === 'Aktif');
  const p = pekerja[Math.floor(Math.random() * pekerja.length)];
  const apdList = ['helm', 'rompi', 'sepatu'];
  const missing = [apdList[Math.floor(Math.random() * apdList.length)]];
  SIGAPSimulator.simulasiPelanggaranAPD(p.id, missing);
  renderNotifDropdown();
}

function demoJatuh() {
  const pekerja = SIGAPState.getPekerja().filter(p => p.status === 'Aktif');
  const p = pekerja[Math.floor(Math.random() * pekerja.length)];
  SIGAPSimulator.simulasiDugaanJatuh(p.id);
  renderNotifDropdown();
}

function demoSOS() {
  const pekerja = SIGAPState.getPekerja().filter(p => p.status === 'Aktif');
  const p = pekerja[Math.floor(Math.random() * pekerja.length)];
  SIGAPSimulator.simulasiSOS(p.id);
  renderNotifDropdown();
}

function demoGetar() {
  const gelang = SIGAPState.getGelang().filter(g => g.status === 'Aktif');
  if (gelang.length === 0) return SIGAPSimulator.showToast('Tidak ada gelang aktif', 'peringatan');
  const g = gelang[Math.floor(Math.random() * gelang.length)];
  SIGAPSimulator.simulasiTesGetar(g.id, 'Standar');
}

function demoOffline() {
  const gelang = SIGAPState.getGelang().filter(g => g.status === 'Aktif');
  if (gelang.length === 0) return SIGAPSimulator.showToast('Semua gelang sudah offline', 'info');
  const g = gelang[Math.floor(Math.random() * gelang.length)];
  SIGAPSimulator.simulasiGelangOffline(g.id);
}

// ===========================
// PRESENTATION / DEMO MODE
// ===========================
const PRESENTASI_STEPS = [
  { step: 1, label: 'Langkah 1/6: Dashboard Utama & Live CCTV APD', url: '/sigap-protect/pages/dashboard.php' },
  { step: 2, label: 'Langkah 2/6: Data & Penugasan Pekerja', url: '/sigap-protect/pages/pekerja.php' },
  { step: 3, label: 'Langkah 3/6: Monitoring & Presensi Gelang PROTECT', url: '/sigap-protect/pages/gelang.php' },
  { step: 4, label: 'Langkah 4/6: Simulasi Deteksi Jatuh IMU', url: '/sigap-protect/pages/dashboard.php?simulasi=jatuh' },
  { step: 5, label: 'Langkah 5/6: Pengelolaan Insiden Kritis', url: '/sigap-protect/pages/insiden.php' },
  { step: 6, label: 'Langkah 6/6: Riwayat Audit Aktivitas', url: '/sigap-protect/pages/riwayat.php' }
];

function initPresentationState() {
  const isPresenting = localStorage.getItem('sigap_presentasi_mode') === 'true';
  const tb = document.getElementById('presentation-toolbar');
  if (isPresenting) {
    document.body.classList.add('presentasi-mode');
    if (tb) {
      tb.style.display = 'flex';
      updatePresToolbarUI();
    }
  } else {
    document.body.classList.remove('presentasi-mode');
    if (tb) tb.style.display = 'none';
  }
}

function togglePresentasiMode() {
  const isCurrentlyOn = localStorage.getItem('sigap_presentasi_mode') === 'true';
  const nextState = !isCurrentlyOn;
  localStorage.setItem('sigap_presentasi_mode', nextState);
  
  const tb = document.getElementById('presentation-toolbar');
  if (nextState) {
    document.body.classList.add('presentasi-mode');
    if (tb) {
      tb.style.display = 'flex';
      updatePresToolbarUI();
    }
    SIGAPSimulator.showToast('📽 Mode Presentasi Video Aktif — Navigasi alur demo siap', 'info');
  } else {
    document.body.classList.remove('presentasi-mode');
    if (tb) tb.style.display = 'none';
    SIGAPSimulator.showToast('Mode Presentasi ditutup', 'info');
  }
}

function getCurrentStepIndex() {
  const path = window.location.pathname;
  const search = window.location.search;
  if (path.includes('dashboard')) return 0;
  if (path.includes('pekerja')) return 1;
  if (path.includes('gelang') && !search.includes('action=getar')) return 2;
  if (path.includes('cctv') && !search.includes('action=simulasi')) return 3;
  if (path.includes('cctv') && search.includes('action=simulasi')) return 4;
  if (path.includes('gelang') && search.includes('action=getar')) return 5;
  if (path.includes('insiden')) return 6;
  if (path.includes('riwayat')) return 7;
  return 0;
}

function updatePresToolbarUI() {
  const idx = getCurrentStepIndex();
  const current = PRESENTASI_STEPS[idx];
  const lbl = document.getElementById('pres-step-label');
  const btnPrev = document.getElementById('pres-btn-prev');
  const btnNext = document.getElementById('pres-btn-next');

  if (lbl && current) lbl.textContent = current.label;
  if (btnPrev) btnPrev.disabled = (idx === 0);
  if (btnNext) btnNext.disabled = (idx === PRESENTASI_STEPS.length - 1);

  // Auto trigger action if any
  if (window.location.search.includes('action=simulasi') && typeof bukaModalSimulasiCCTV === 'function') {
    setTimeout(bukaModalSimulasiCCTV, 400);
  } else if (window.location.search.includes('action=getar') && typeof bukaModalTesGetar === 'function') {
    setTimeout(() => bukaModalTesGetar('PROTECT-001', 'Aditya Pratama'), 400);
  }
}

function presNextStep() {
  const idx = getCurrentStepIndex();
  if (idx < PRESENTASI_STEPS.length - 1) {
    window.location.href = PRESENTASI_STEPS[idx + 1].url;
  }
}

function presPrevStep() {
  const idx = getCurrentStepIndex();
  if (idx > 0) {
    window.location.href = PRESENTASI_STEPS[idx - 1].url;
  }
}

// ===========================
// UTILS
// ===========================
function formatWaktu(str) {
  if (!str) return '-';
  return str;
}

function getStatusBadge(status) {
  const map = {
    'Aktif': '<span class="badge badge-green"><span class="status-dot aktif"></span>Aktif</span>',
    'Tidak Aktif': '<span class="badge badge-gray"><span class="status-dot tidak-aktif"></span>Tidak Aktif</span>',
    'Perlu Perhatian': '<span class="badge badge-orange"><span class="status-dot perlu-perhatian"></span>Perlu Perhatian</span>',
    'Baru': '<span class="badge badge-red">Baru</span>',
    'Perlu Verifikasi': '<span class="badge badge-yellow">Perlu Verifikasi</span>',
    'Diproses': '<span class="badge badge-blue">Diproses</span>',
    'Selesai': '<span class="badge badge-green">Selesai</span>',
    'Alarm Palsu': '<span class="badge badge-gray">Alarm Palsu</span>',
  };
  return map[status] || `<span class="badge badge-gray">${status}</span>`;
}

function getPrioritasBadge(p) {
  const map = {
    'Kritis': '<span style="color:var(--red);font-weight:700;font-size:12px">🔴 Kritis</span>',
    'Tinggi': '<span style="color:var(--orange-dark);font-weight:700;font-size:12px">🟠 Tinggi</span>',
    'Sedang': '<span style="color:var(--yellow);font-weight:700;font-size:12px">🟡 Sedang</span>',
    'Rendah': '<span style="color:var(--green);font-weight:700;font-size:12px">🟢 Rendah</span>',
  };
  return map[p] || p;
}

function getJenisBadge(jenis) {
  const map = {
    'Pelanggaran APD': '<span class="badge badge-orange"><i data-lucide="hard-hat" style="width:11px;height:11px"></i> Pelanggaran APD</span>',
    'Dugaan Jatuh': '<span class="badge badge-red"><i data-lucide="activity" style="width:11px;height:11px"></i> Dugaan Jatuh</span>',
    'SOS': '<span class="badge badge-red" style="background:#fee2e2;color:#991b1b">🆘 SOS</span>',
    'Perangkat Offline': '<span class="badge badge-gray"><i data-lucide="wifi-off" style="width:11px;height:11px"></i> Offline</span>',
  };
  return map[jenis] || `<span class="badge badge-gray">${jenis}</span>`;
}

function getPekerjaById(id) {
  return SIGAPState.getPekerja().find(p => p.id === id);
}

function getGelangById(id) {
  return SIGAPState.getGelang().find(g => g.id === id);
}
