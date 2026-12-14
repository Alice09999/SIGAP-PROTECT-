// demo-state.js — Manajemen state SIGAP PROTECT
// ============================================================
// Versi integrasi backend: seluruh fungsi & nama fungsi dipertahankan
// seperti versi sebelumnya, tetapi sumber datanya kini REST API
// (/api/*.php) yang terhubung ke MySQL `db_sigap_protect`.
//
// Strategi:
//   - loadAll()   : memuat seluruh koleksi dari database saat halaman dibuka
//   - pembacaan    : disinkronkan dari cache di memori (tetap sinkron seperti dulu)
//   - penulisan    : perubahan lokal diterapkan dulu (UI langsung berubah),
//                    lalu dikirim ke server; bila gagal -> notifikasi error
//                    dan state dimuat ulang dari database
// ============================================================

window.SIGAPState = (function() {
  const API_BASE = '/sigap-protect/api/';

  const ENDPOINTS = {
    stats:      'stats.php',
    pekerja:    'pekerja.php',
    gelang:     'gelang.php',
    insiden:    'insiden.php',
    riwayat:    'riwayat.php',
    notifikasi: 'notifikasi.php',
    grafik:     'grafik.php',
    pengaturan: 'pengaturan.php'
  };

  function blankState() {
    return {
      stats: null,
      pekerja: [],
      gelang: [],
      insiden: [],
      riwayat: [],
      notifikasi: [],
      grafikInsiden: [],
      pengaturan: {},
      koneksi: {}
    };
  }

  let _state = blankState();
  let _loadPromise = null;

  // ----------------------------------------------------------
  // Util: notifikasi & HTTP
  // ----------------------------------------------------------
  function toast(pesan, tipe) {
    if (window.SIGAPSimulator && SIGAPSimulator.showToast) {
      SIGAPSimulator.showToast(pesan, tipe || 'error');
    } else {
      console.warn('[SIGAP] ' + pesan);
    }
  }

  async function request(path, options) {
    const res = await fetch(API_BASE + path, options);
    let data = null;
    try { data = await res.json(); } catch (e) { data = null; }
    if (!res.ok || !data || data.success === false) {
      throw new Error((data && (data.error || data.message)) || ('HTTP ' + res.status));
    }
    return data;
  }

  function send(method, path, body) {
    return request(path, {
      method: method,
      headers: { 'Content-Type': 'application/json' },
      body: body ? JSON.stringify(body) : undefined
    });
  }

  // ----------------------------------------------------------
  // Muat ulang data dari database
  // ----------------------------------------------------------
  async function refreshOne(kind) {
    const path = ENDPOINTS[kind];
    if (!path) return;
    const data = await request(path);
    if (kind === 'stats') {
      _state.stats = data.data || {};
    } else if (kind === 'notifikasi') {
      _state.notifikasi = (data.data && data.data.items) || [];
    } else if (kind === 'pengaturan') {
      _state.pengaturan = data.data || {};
    } else if (kind === 'grafik') {
      _state.grafikInsiden = data.data || [];
    } else {
      _state[kind] = data.data || [];
    }
  }

  function refresh(kinds) {
    return Promise.all((kinds || Object.keys(ENDPOINTS)).map(refreshOne));
  }

  /** Render ulang komponen halaman yang sedang terbuka (bila ada). */
  function rerenderPage() {
    const fungsional = [
      'loadStats', 'initChart', 'renderGelangStatus', 'renderInsidenAktif',
      'renderTabelPekerja', 'renderTabelInsiden', 'renderTabelRiwayat',
      'renderGelangCards', 'renderStatsSummary', 'renderNotifDropdown',
      'updateBadgeNotif'
    ];
    fungsional.forEach(function(fn) {
      if (typeof window[fn] === 'function') {
        try { window[fn](); } catch (e) { console.warn(e); }
      }
    });
  }

  /**
   * Muat seluruh data dari database (idempoten — aman dipanggil berulang).
   * Bila gagal, state tetap kosong dan sebuah error dilempar.
   */
  function loadAll(force) {
    if (_loadPromise && !force) return _loadPromise;

    _loadPromise = Promise.all(Object.keys(ENDPOINTS).map(refreshOne))
      .then(function() { return _state; })
      .catch(function(err) {
        _loadPromise = null;
        console.error('[SIGAP] Gagal memuat data dari database:', err);
        toast('Gagal memuat data dari database: ' + err.message, 'error');
        throw err;
      });

    return _loadPromise;
  }

  /**
   * Penulisan optimis: jalankan perubahan lokal dulu, lalu sinkronkan ke
   * server. Setelah sukses, koleksi terkait dimuat ulang agar ID buatan
   * database (INC-/LOG-/NOTIF-) selalu akurat.
   */
  function mutate(localFn, method, path, body, refreshAfter) {
    if (typeof localFn === 'function') {
      try { localFn(_state); } catch (e) { console.warn(e); }
    }
    rerenderPage();

    const after = Array.isArray(refreshAfter) ? refreshAfter.slice() : [];
    if (!after.includes('stats')) after.push('stats');

    return send(method, path, body)
      .then(function() { return refresh(after); })
      .then(rerenderPage)
      .catch(function(err) {
        console.warn('[SIGAP] Sinkronisasi ke database gagal:', err);
        toast('Gagal menyimpan ke database: ' + err.message, 'error');
        loadAll(true).then(rerenderPage).catch(function() {});
        throw err;
      });
  }

  // ----------------------------------------------------------
  // API publik
  // ----------------------------------------------------------
  return {
    // --- state dasar ---
    get: function() { return _state; },
    save: function() { return true; }, // data kini disimpan lewat REST API
    loadAll: loadAll,
    reload: function() {
      return loadAll(true).then(function() { rerenderPage(); return _state; });
    },
    reset: async function() {
      await send('POST', 'reset.php', {});
      await loadAll(true);
      rerenderPage();
      return _state;
    },

    // --- Pekerja ---
    getPekerja: function() { return _state.pekerja; },
    addPekerja: function(p) {
      mutate(function(s) { s.pekerja.push(p); }, 'POST', ENDPOINTS.pekerja, p, ['pekerja']);
    },
    updatePekerja: function(id, data) {
      mutate(function(s) {
        const idx = s.pekerja.findIndex(x => x.id === id);
        if (idx >= 0) s.pekerja[idx] = Object.assign({}, s.pekerja[idx], data);
      }, 'PUT', ENDPOINTS.pekerja, Object.assign({ id: id }, data), ['pekerja']);
    },
    deletePekerja: function(id) {
      mutate(function(s) {
        s.pekerja = s.pekerja.filter(x => x.id !== id);
      }, 'DELETE', ENDPOINTS.pekerja, { id: id }, ['pekerja']);
    },

    // --- Gelang ---
    getGelang: function() { return _state.gelang; },
    addGelang: function(g) {
      mutate(function(s) { s.gelang.push(g); }, 'POST',
        ENDPOINTS.gelang + '?action=create', g, ['gelang']);
    },
    updateGelang: function(id, data) {
      mutate(function(s) {
        const idx = s.gelang.findIndex(x => x.id === id);
        if (idx >= 0) s.gelang[idx] = Object.assign({}, s.gelang[idx], data);
      }, 'PUT', ENDPOINTS.gelang, Object.assign({ id: id }, data), ['gelang']);
    },
    deleteGelang: function(id) {
      // Tidak ada endpoint hapus gelang (perangkat tidak boleh hilang begitu saja)
      console.warn('[SIGAP] Penghapusan gelang tidak didukung backend:', id);
    },

    assignGelang: function(gelangId, pekerjaId, status, waktu, jamKerja) {
      const now = waktu || this.nowStr();
      const body = {
        action: 'assign',
        gelangId: gelangId,
        pekerjaId: pekerjaId,
        status: status || 'Aktif',
        jamKerja: jamKerja || '08:00 - 17:00 WIB'
      };

      mutate(function(s) {
        let g = s.gelang.find(x => x.id === gelangId);
        const p = s.pekerja.find(x => x.id === pekerjaId);

        if (!g) {
          g = { id: gelangId, pekerja: pekerjaId, status: body.status,
                aktivitasTerakhir: now, battery: 95, jamKerja: body.jamKerja };
          s.gelang.push(g);
        }

        // Bersihkan pekerja lama pemegang gelang ini
        if (g.pekerja && g.pekerja !== pekerjaId) {
          const oldP = s.pekerja.find(x => x.id === g.pekerja);
          if (oldP && oldP.gelang === gelangId) oldP.gelang = null;
        }
        // Bersihkan gelang lama pekerja ini
        if (p && p.gelang && p.gelang !== gelangId) {
          const oldG = s.gelang.find(x => x.id === p.gelang);
          if (oldG) { oldG.pekerja = null; oldG.status = 'Tidak Aktif'; }
        }

        g.pekerja = pekerjaId;
        g.status = body.status;
        g.aktivitasTerakhir = now;
        g.jamKerja = body.jamKerja;

        if (p) {
          p.gelang = gelangId;
          p.status = body.status;
          p.jamKerja = body.jamKerja;
        }

        s.riwayat.unshift({
          id: 'LOG-' + String(s.riwayat.length + 1).padStart(3, '0'),
          waktu: now,
          kategori: 'Gelang',
          aktivitas: 'Presensi Masuk & Penugasan Gelang',
          detail: gelangId + ' diserahkan ke ' + (p ? p.nama : 'Pekerja')
                + ' (' + (p ? p.divisi : '-') + ') • Jam Kerja: ' + body.jamKerja,
          user: 'Pengawas K3'
        });
      }, 'POST', ENDPOINTS.gelang, body, ['gelang', 'pekerja', 'riwayat']);

      return { success: true };
    },

    unassignGelang: function(gelangId, waktu) {
      const now = waktu || this.nowStr();
      const body = { action: 'unassign', gelangId: gelangId };

      mutate(function(s) {
        const g = s.gelang.find(x => x.id === gelangId);
        if (!g) return;
        const p = s.pekerja.find(x => x.id === g.pekerja);
        const nama = p ? p.nama : 'Pekerja';

        g.pekerja = null;
        g.status = 'Tidak Aktif';
        g.aktivitasTerakhir = now;

        if (p) { p.gelang = null; p.status = 'Tidak Aktif'; }

        s.riwayat.unshift({
          id: 'LOG-' + String(s.riwayat.length + 1).padStart(3, '0'),
          waktu: now,
          kategori: 'Gelang',
          aktivitas: 'Pengembalian Gelang (Selesai Shift)',
          detail: gelangId + ' dikembalikan oleh ' + nama + ' ke Pos K3',
          user: 'Pengawas K3'
        });
      }, 'POST', ENDPOINTS.gelang, body, ['gelang', 'pekerja', 'riwayat']);

      return true;
    },

    // --- Insiden ---
    getInsiden: function() { return _state.insiden; },
    addInsiden: function(inc) {
      mutate(function(s) { s.insiden.unshift(inc); }, 'POST', ENDPOINTS.insiden,
        inc, ['insiden', 'grafik']);
    },
    updateInsiden: function(id, data) {
      mutate(function(s) {
        const idx = s.insiden.findIndex(x => x.id === id);
        if (idx >= 0) s.insiden[idx] = Object.assign({}, s.insiden[idx], data);
      }, 'PATCH', ENDPOINTS.insiden, Object.assign({ id: id }, data), ['insiden', 'grafik']);
    },

    // --- Riwayat ---
    getRiwayat: function() { return _state.riwayat; },
    addRiwayat: function(log) {
      mutate(function(s) { s.riwayat.unshift(log); }, 'POST', ENDPOINTS.riwayat,
        log, ['riwayat']);
    },

    // --- Notifikasi ---
    getNotifikasi: function() { return _state.notifikasi; },
    addNotifikasi: function(n) {
      mutate(function(s) { s.notifikasi.unshift(n); }, 'POST', ENDPOINTS.notifikasi,
        n, ['notifikasi']);
    },
    tandaiDibaca: function(id) {
      mutate(function(s) {
        const n = s.notifikasi.find(x => x.id === id);
        if (n) n.dibaca = true;
      }, 'PATCH', ENDPOINTS.notifikasi, { id: id }, ['notifikasi']);
    },
    tandaiSemuaDibaca: function() {
      mutate(function(s) {
        s.notifikasi.forEach(n => { n.dibaca = true; });
      }, 'PATCH', ENDPOINTS.notifikasi, { semua: true }, ['notifikasi']);
    },

    // --- Statistik (diambil dari server api/stats.php dengan fallback lokal) ---
    getStats: function() {
      const s = _state;
      if (s.stats && typeof s.stats === 'object') {
        return {
          totalPekerja: (s.stats.totalPekerja !== undefined) ? s.stats.totalPekerja : s.pekerja.length,
          gelangAktif: (s.stats.gelangAktif !== undefined) ? s.stats.gelangAktif : s.gelang.filter(g => g.status === 'Aktif').length,
          pelanggaranAPD: (s.stats.pelanggaranAPD !== undefined) ? s.stats.pelanggaranAPD : s.insiden.filter(i => i.jenis === 'Pelanggaran APD').length,
          dugaanJatuh: (s.stats.dugaanJatuh !== undefined) ? s.stats.dugaanJatuh : s.insiden.filter(i => i.jenis === 'Dugaan Jatuh').length,
          sos: (s.stats.sos !== undefined) ? s.stats.sos : s.insiden.filter(i => i.jenis === 'SOS').length,
          insidenAktif: (s.stats.insidenAktif !== undefined) ? s.stats.insidenAktif : s.insiden.filter(i => i.status !== 'Selesai' && i.status !== 'Alarm Palsu').length,
          notifBelumDibaca: (s.stats.notifBelumDibaca !== undefined) ? s.stats.notifBelumDibaca : s.notifikasi.filter(n => !n.dibaca).length
        };
      }
      return {
        totalPekerja: s.pekerja.length,
        gelangAktif: s.gelang.filter(g => g.status === 'Aktif').length,
        pelanggaranAPD: s.insiden.filter(i => i.jenis === 'Pelanggaran APD').length,
        dugaanJatuh: s.insiden.filter(i => i.jenis === 'Dugaan Jatuh').length,
        sos: s.insiden.filter(i => i.jenis === 'SOS').length,
        insidenAktif: s.insiden.filter(i => i.status !== 'Selesai' && i.status !== 'Alarm Palsu').length,
        notifBelumDibaca: s.notifikasi.filter(n => !n.dibaca).length
      };
    },

    // --- Grafik 7 hari (dihitung server dari tabel insiden) ---
    getGrafik: function() { return _state.grafikInsiden; },

    // --- Pengaturan ---
    getPengaturan: function() { return _state.pengaturan; },
    updatePengaturan: function(data) {
      mutate(function(s) {
        s.pengaturan = Object.assign({}, s.pengaturan, data);
      }, 'PUT', ENDPOINTS.pengaturan, data, ['pengaturan']);
    },

    // --- Koneksi / status integrasi ---
    getKoneksi: function() { return _state.koneksi; },
    loadKoneksi: function() {
      return request('health.php').then(function(data) {
        _state.koneksi = data.data || {};
        return _state.koneksi;
      });
    },

    // --- Generator ID (mengikuti data database) ---
    generateId: function(prefix) {
      let koleksi = [];
      if (prefix === 'INC') koleksi = _state.insiden;
      else if (prefix === 'LOG') koleksi = _state.riwayat;
      else if (prefix === 'NOTIF') koleksi = _state.notifikasi;
      else if (prefix === 'WRK') koleksi = _state.pekerja;
      else {
        koleksi = _state.insiden.concat(_state.riwayat, _state.notifikasi, _state.pekerja);
      }

      const existing = koleksi.map(x => x.id);
      let n = existing.length + 1;
      while (existing.includes(prefix + '-' + String(n).padStart(3, '0'))) n++;
      return prefix + '-' + String(n).padStart(3, '0');
    },

    generateLogId: function() {
      return this.generateId('LOG');
    },

    generateNotifId: function() {
      return this.generateId('NOTIF');
    },

    nowStr: function() {
      return new Date().toLocaleString('id-ID', {
        year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hour12: false
      }).replace(/(\d+)\/(\d+)\/(\d+),/, '$3-$2-$1');
    }
  };
})();
