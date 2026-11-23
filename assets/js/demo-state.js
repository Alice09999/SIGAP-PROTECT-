// demo-state.js — Manajemen state simulasi SIGAP PROTECT

window.SIGAPState = (function() {
  const KEY = 'sigap_state';

  function getDefault() {
    // Deep clone dari data default
    return JSON.parse(JSON.stringify(window.SIGAP_DEFAULT_DATA));
  }

  function load() {
    try {
      let raw = localStorage.getItem(KEY);
      if (!raw) return getDefault();
      // Auto-migrate: jika masih dataset lama dengan BAND-xxx atau Perlu Perhatian
      if (raw.includes('BAND-') || raw.includes('Perlu Perhatian')) {
        const fresh = getDefault();
        save(fresh);
        return fresh;
      }
      if (raw.includes('Nadia Putri')) {
        raw = raw.replace(/Nadia Putri/g, 'Udin Wahyudi');
        localStorage.setItem(KEY, raw);
      }
      return JSON.parse(raw);
    } catch(e) {
      return getDefault();
    }
  }

  function save(state) {
    try {
      localStorage.setItem(KEY, JSON.stringify(state));
    } catch(e) {
      console.warn('Gagal menyimpan state:', e);
    }
  }

  function reset() {
    localStorage.removeItem(KEY);
    return getDefault();
  }

  // State aktif saat ini
  let _state = load();

  return {
    get: function() { return _state; },
    save: function() { save(_state); },
    reset: function() {
      _state = reset();
      return _state;
    },
    reload: function() {
      _state = load();
      return _state;
    },

    // Pekerja
    getPekerja: function() { return _state.pekerja; },
    addPekerja: function(p) {
      _state.pekerja.push(p);
      save(_state);
    },
    updatePekerja: function(id, data) {
      const idx = _state.pekerja.findIndex(x => x.id === id);
      if (idx >= 0) { _state.pekerja[idx] = { ..._state.pekerja[idx], ...data }; save(_state); }
    },
    deletePekerja: function(id) {
      _state.pekerja = _state.pekerja.filter(x => x.id !== id);
      save(_state);
    },

    // Gelang
    getGelang: function() { return _state.gelang; },
    addGelang: function(g) {
      _state.gelang.push(g);
      save(_state);
    },
    updateGelang: function(id, data) {
      const idx = _state.gelang.findIndex(x => x.id === id);
      if (idx >= 0) { _state.gelang[idx] = { ..._state.gelang[idx], ...data }; save(_state); }
    },
    deleteGelang: function(id) {
      _state.gelang = _state.gelang.filter(x => x.id !== id);
      save(_state);
    },
    assignGelang: function(gelangId, pekerjaId, status, waktu, jamKerja) {
      const now = waktu || (this.nowStr ? this.nowStr() : new Date().toISOString());
      let g = _state.gelang.find(x => x.id === gelangId);
      const p = _state.pekerja.find(x => x.id === pekerjaId);

      // Jika gelang belum ada di daftar, daftarkan baru
      if (!g) {
        g = { id: gelangId, pekerja: pekerjaId, status: status || 'Aktif', aktivitasTerakhir: now, battery: 95 };
        _state.gelang.push(g);
      }

      // Bersihkan pekerja lama jika gelang ini sebelumnya dipegang pekerja lain
      if (g.pekerja && g.pekerja !== pekerjaId) {
        const oldP = _state.pekerja.find(x => x.id === g.pekerja);
        if (oldP && oldP.gelang === gelangId) {
          oldP.gelang = null;
        }
      }

      // Bersihkan gelang lama pekerja jika dia sebelumnya memegang gelang lain
      if (p && p.gelang && p.gelang !== gelangId) {
        const oldG = _state.gelang.find(x => x.id === p.gelang);
        if (oldG) {
          oldG.pekerja = null;
          oldG.status = 'Tidak Aktif';
        }
      }

      // Pasangkan gelang & pekerja
      const finalStatus = status || 'Aktif';
      g.pekerja = pekerjaId;
      g.status = finalStatus;
      g.aktivitasTerakhir = now;
      g.jamKerja = jamKerja || '08:00 - 17:00 WIB';

      if (p) {
        p.gelang = gelangId;
        p.status = finalStatus;
        p.jamKerja = jamKerja || '08:00 - 17:00 WIB';
      }

      // Catat log riwayat
      const nama = p ? p.nama : 'Pekerja';
      const divisi = p ? p.divisi : '-';
      _state.riwayat.unshift({
        id: 'LOG-' + String(_state.riwayat.length + 1).padStart(3, '0'),
        waktu: now,
        kategori: 'Gelang',
        aktivitas: 'Presensi Masuk & Penugasan Gelang',
        detail: `${gelangId} diserahkan ke ${nama} (${divisi}) • Jam Kerja: ${g.jamKerja}`,
        user: 'Pengawas K3'
      });

      save(_state);
      return { success: true, gelang: g, pekerja: p };
    },
    unassignGelang: function(gelangId, waktu) {
      const now = waktu || (this.nowStr ? this.nowStr() : new Date().toISOString());
      const g = _state.gelang.find(x => x.id === gelangId);
      if (!g) return false;

      const p = _state.pekerja.find(x => x.id === g.pekerja);
      const nama = p ? p.nama : 'Pekerja';

      g.pekerja = null;
      g.status = 'Tidak Aktif';
      g.aktivitasTerakhir = now;

      if (p) {
        p.gelang = null;
        p.status = 'Tidak Aktif';
      }

      _state.riwayat.unshift({
        id: 'LOG-' + String(_state.riwayat.length + 1).padStart(3, '0'),
        waktu: now,
        kategori: 'Gelang',
        aktivitas: 'Pengembalian Gelang (Selesai Shift)',
        detail: `${gelangId} dikembalikan oleh ${nama} ke Pos K3`,
        user: 'Pengawas K3'
      });

      save(_state);
      return true;
    },

    // Insiden
    getInsiden: function() { return _state.insiden; },
    addInsiden: function(inc) {
      _state.insiden.unshift(inc);
      save(_state);
    },
    updateInsiden: function(id, data) {
      const idx = _state.insiden.findIndex(x => x.id === id);
      if (idx >= 0) { _state.insiden[idx] = { ..._state.insiden[idx], ...data }; save(_state); }
    },

    // Riwayat
    getRiwayat: function() { return _state.riwayat; },
    addRiwayat: function(log) {
      _state.riwayat.unshift(log);
      save(_state);
    },

    // Notifikasi
    getNotifikasi: function() { return _state.notifikasi; },
    addNotifikasi: function(n) {
      _state.notifikasi.unshift(n);
      save(_state);
    },
    tandaiDibaca: function(id) {
      const n = _state.notifikasi.find(x => x.id === id);
      if (n) { n.dibaca = true; save(_state); }
    },
    tandaiSemuaDibaca: function() {
      _state.notifikasi.forEach(n => n.dibaca = true);
      save(_state);
    },

    // Statistik
    getStats: function() {
      const s = _state;
      return {
        totalPekerja: s.pekerja.length,
        gelangAktif: s.gelang.filter(g => g.status === 'Aktif').length,
        pelanggaranAPD: s.insiden.filter(i => i.jenis === 'Pelanggaran APD').length,
        dugaanJatuh: s.insiden.filter(i => i.jenis === 'Dugaan Jatuh').length,
        notifBelumDibaca: s.notifikasi.filter(n => !n.dibaca).length
      };
    },

    // Grafik
    getGrafik: function() { return _state.grafikInsiden; },

    // Pengaturan
    getPengaturan: function() { return _state.pengaturan; },
    updatePengaturan: function(data) {
      _state.pengaturan = { ..._state.pengaturan, ...data };
      save(_state);
    },

    // Koneksi
    getKoneksi: function() { return _state.koneksi; },

    // ID generator
    generateId: function(prefix) {
      const existing = _state.insiden.map(x => x.id);
      let n = existing.length + 1;
      while (existing.includes(prefix + '-' + String(n).padStart(3,'0'))) n++;
      return prefix + '-' + String(n).padStart(3, '0');
    },

    generateLogId: function() {
      return 'LOG-' + String(_state.riwayat.length + 1).padStart(3, '0');
    },

    generateNotifId: function() {
      return 'NOTIF-' + String(_state.notifikasi.length + 1).padStart(3, '0');
    },

    nowStr: function() {
      return new Date().toLocaleString('id-ID', {
        year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hour12: false
      }).replace(/(\d+)\/(\d+)\/(\d+),/, '$3-$2-$1');
    }
  };
})();
