// simulator.js — Mesin simulasi SIGAP PROTECT

window.SIGAPSimulator = (function() {

  function showToast(pesan, tipe = 'info', durasi = 4000) {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const id = 'toast-' + Date.now();
    const icons = { sukses: 'check-circle', error: 'x-circle', peringatan: 'alert-triangle', info: 'info', kritis: 'alert-octagon' };
    const colors = { sukses: 'toast-sukses', error: 'toast-error', peringatan: 'toast-peringatan', info: 'toast-info', kritis: 'toast-kritis' };
    const html = `
      <div id="${id}" class="toast-item ${colors[tipe] || 'toast-info'}">
        <i data-lucide="${icons[tipe] || 'info'}" class="toast-icon"></i>
        <div class="toast-body">
          <div class="toast-pesan">${pesan}</div>
          <div class="toast-label">Data Simulasi</div>
        </div>
        <button class="toast-close" onclick="document.getElementById('${id}').remove()">
          <i data-lucide="x"></i>
        </button>
      </div>`;
    container.insertAdjacentHTML('beforeend', html);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    setTimeout(() => {
      const el = document.getElementById(id);
      if (el) { el.classList.add('toast-fade-out'); setTimeout(() => el.remove(), 400); }
    }, durasi);
  }

  function updateStatsDashboard() {
    const stats = SIGAPState.getStats();
    const els = {
      'stat-total-pekerja': stats.totalPekerja,
      'stat-gelang-aktif': stats.gelangAktif,
      'stat-pelanggaran-apd': stats.pelanggaranAPD,
      'stat-dugaan-jatuh': stats.dugaanJatuh
    };
    Object.entries(els).forEach(([id, val]) => {
      const el = document.getElementById(id);
      if (el) animateNumber(el, val);
    });
    updateBadgeNotif();
    if (typeof updateAktivitasTerbaru === 'function') updateAktivitasTerbaru();
    if (typeof updateTabelInsiden === 'function') updateTabelInsiden();
    if (typeof updateTabelGelang === 'function') updateTabelGelang();
  }

  function animateNumber(el, target) {
    const start = parseInt(el.textContent) || 0;
    if (start === target) return;
    const dur = 600;
    const step = (target - start) / (dur / 16);
    let cur = start;
    const timer = setInterval(() => {
      cur += step;
      if ((step > 0 && cur >= target) || (step < 0 && cur <= target)) {
        el.textContent = target;
        clearInterval(timer);
      } else {
        el.textContent = Math.round(cur);
      }
    }, 16);
  }

  function updateBadgeNotif() {
    const badge = document.getElementById('notif-badge');
    if (!badge) return;
    const jumlah = SIGAPState.getStats().notifBelumDibaca;
    badge.textContent = jumlah;
    badge.style.display = jumlah > 0 ? 'flex' : 'none';
  }

  function tambahNotifikasi(judul, pesan, jenis, insidenId) {
    const n = {
      id: SIGAPState.generateNotifId(),
      waktu: SIGAPState.nowStr(),
      judul, pesan, jenis,
      dibaca: false,
      insidenId: insidenId || null
    };
    SIGAPState.addNotifikasi(n);
    updateBadgeNotif();
    return n;
  }

  function tambahRiwayat(kategori, aktivitas, detail, user) {
    const log = {
      id: SIGAPState.generateLogId(),
      waktu: SIGAPState.nowStr(),
      kategori, aktivitas, detail,
      user: user || 'Sistem'
    };
    SIGAPState.addRiwayat(log);
    return log;
  }

  // === SIMULASI PELANGGARAN APD ===
  function simulasiPelanggaranAPD(pekerjaId, apdMissing) {
    const state = SIGAPState.get();
    const pekerja = state.pekerja.find(p => p.id === pekerjaId);
    if (!pekerja) return;

    const apd = { helm: true, rompi: true, sepatu: true };
    if (apdMissing) apdMissing.forEach(a => { apd[a] = false; });

    const insidenId = SIGAPState.generateId('INC');
    const insiden = {
      id: insidenId,
      waktu: SIGAPState.nowStr(),
      pekerjaId: pekerja.id,
      jenis: 'Pelanggaran APD',
      prioritas: 'Tinggi',
      status: 'Baru',
      sumber: 'CCTV-01',
      keterangan: `Pekerja tidak menggunakan APD lengkap di area kerja. (Simulasi)`,
      catatan: '',
      apd
    };
    SIGAPState.addInsiden(insiden);
    tambahNotifikasi(
      `Pelanggaran APD — ${pekerja.nama}`,
      `APD tidak lengkap terdeteksi. (Simulasi)`,
      'peringatan', insidenId
    );
    tambahRiwayat('Insiden', `Pelanggaran APD disimulasikan — ${pekerja.nama}`, `Sumber: CCTV-01`, 'Sistem');
    showToast(`⚠️ Pelanggaran APD: ${pekerja.nama}`, 'peringatan');
    updateStatsDashboard();
    return insiden;
  }

  // === SIMULASI DUGAAN JATUH ===
  function simulasiDugaanJatuh(pekerjaId) {
    const state = SIGAPState.get();
    const pekerja = state.pekerja.find(p => p.id === pekerjaId);
    const gelang = state.gelang.find(g => g.pekerja === pekerjaId);
    if (!pekerja) return;

    const insidenId = SIGAPState.generateId('INC');
    const insiden = {
      id: insidenId,
      waktu: SIGAPState.nowStr(),
      pekerjaId: pekerja.id,
      jenis: 'Dugaan Jatuh',
      prioritas: 'Kritis',
      status: 'Baru',
      sumber: gelang ? gelang.id : 'PROTECT-???',
      keterangan: `Sensor gelang mendeteksi pola gerakan menyerupai jatuh. (Simulasi)`,
      catatan: '',
      apd: { helm: true, rompi: true, sepatu: true }
    };
    SIGAPState.addInsiden(insiden);
    tambahNotifikasi(
      `🚨 Dugaan Jatuh — ${pekerja.nama}`,
      `Sensor gelang ${gelang ? gelang.id : ''} mendeteksi pola jatuh. (Simulasi)`,
      'kritis', insidenId
    );
    tambahRiwayat('Insiden', `Dugaan jatuh disimulasikan — ${pekerja.nama}`, `Sumber: ${gelang ? gelang.id : 'N/A'}`, 'Sistem');
    showToast(`🚨 Dugaan Jatuh: ${pekerja.nama}`, 'kritis', 6000);
    updateStatsDashboard();
    return insiden;
  }

  // === SIMULASI SOS ===
  function simulasiSOS(pekerjaId) {
    const state = SIGAPState.get();
    const pekerja = state.pekerja.find(p => p.id === pekerjaId);
    const gelang = state.gelang.find(g => g.pekerja === pekerjaId);
    if (!pekerja) return;

    const insidenId = SIGAPState.generateId('INC');
    const insiden = {
      id: insidenId,
      waktu: SIGAPState.nowStr(),
      pekerjaId: pekerja.id,
      jenis: 'SOS',
      prioritas: 'Kritis',
      status: 'Baru',
      sumber: gelang ? gelang.id : 'PROTECT-???',
      keterangan: `Tombol SOS ditekan oleh pekerja. (Simulasi)`,
      catatan: '',
      apd: { helm: true, rompi: true, sepatu: true }
    };
    SIGAPState.addInsiden(insiden);
    tambahNotifikasi(
      `🆘 SOS — ${pekerja.nama}`,
      `Panggilan darurat dari ${pekerja.nama}. (Simulasi)`,
      'kritis', insidenId
    );
    tambahRiwayat('Insiden', `SOS disimulasikan — ${pekerja.nama}`, `Sumber: ${gelang ? gelang.id : 'N/A'}`, 'Sistem');
    showToast(`🆘 SOS Darurat: ${pekerja.nama}`, 'kritis', 8000);
    updateStatsDashboard();
    return insiden;
  }

  // === SIMULASI TES GETAR ===
  function simulasiTesGetar(gelangId, pola) {
    const state = SIGAPState.get();
    const gelang = state.gelang.find(g => g.id === gelangId);
    const pekerja = gelang ? state.pekerja.find(p => p.id === gelang.pekerja) : null;
    const namaPekerja = pekerja ? pekerja.nama : 'Tidak diketahui';
    const polaDeskripsi = pola || '5 Detik Hidup — 5 Detik Mati (Berulang)';

    tambahRiwayat('Gelang', `Tes getar disimulasikan — ${gelangId}`, `Pola: ${polaDeskripsi} — Pekerja: ${namaPekerja}`, 'Pengawas K3');
    showToast(`📳 Getaran terkirim ke ${gelangId} (Pola: 5s Hidup — 5s Mati) • ${namaPekerja}`, 'sukses', 4500);

    // Animasi gelang jika elemen tersedia
    const elGelang = document.querySelector(`[data-gelang="${gelangId}"]`);
    if (elGelang) {
      elGelang.classList.add('gelang-vibrate');
      setTimeout(() => elGelang.classList.remove('gelang-vibrate'), 1500);
    }
  }

  // === SIMULASI GELANG OFFLINE ===
  function simulasiGelangOffline(gelangId) {
    SIGAPState.updateGelang(gelangId, { status: 'Tidak Aktif', aktivitasTerakhir: SIGAPState.nowStr() });
    tambahRiwayat('Gelang', `Gelang offline: ${gelangId}`, `Status diubah ke Tidak Aktif (Simulasi)`, 'Sistem');
    showToast(`📡 Gelang ${gelangId} offline (Simulasi)`, 'peringatan');
    updateStatsDashboard();
    if (typeof updateTabelGelang === 'function') updateTabelGelang();
  }

  // === RESET DEMO ===
  function resetDemo() {
    SIGAPState.reset();
    showToast('🔄 Data simulasi berhasil direset', 'sukses');
    setTimeout(() => location.reload(), 1000);
  }

  return {
    showToast,
    animateNumber,
    updateStatsDashboard,
    updateBadgeNotif,
    tambahNotifikasi,
    tambahRiwayat,
    simulasiPelanggaranAPD,
    simulasiDugaanJatuh,
    simulasiSOS,
    simulasiTesGetar,
    simulasiGelangOffline,
    resetDemo
  };
})();
