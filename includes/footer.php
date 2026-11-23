<?php
// includes/footer.php
?>
<!-- Demo Panel (floating) -->
<div class="demo-panel" id="demo-panel">
  <div class="demo-panel-header">
    <div class="demo-panel-title">Panel Simulasi — Data Demo</div>
    <button class="icon-btn" onclick="toggleDemoPanel()" style="width:28px;height:28px">
      <i data-lucide="x"></i>
    </button>
  </div>
  <div class="demo-buttons">
    <button class="btn btn-secondary btn-sm" onclick="demoAPD()">
      <i data-lucide="hard-hat"></i> Pelanggaran APD
    </button>
    <button class="btn btn-secondary btn-sm" onclick="demoJatuh()">
      <i data-lucide="activity"></i> Dugaan Jatuh
    </button>
    <button class="btn btn-secondary btn-sm" onclick="demoSOS()">
      <i data-lucide="alert-octagon"></i> SOS
    </button>
    <button class="btn btn-secondary btn-sm" onclick="demoGetar()">
      <i data-lucide="watch"></i> Tes Getar
    </button>
    <button class="btn btn-secondary btn-sm" onclick="demoOffline()">
      <i data-lucide="wifi-off"></i> Gelang Offline
    </button>
    <button class="btn btn-danger btn-sm" onclick="confirmResetDemo()">
      <i data-lucide="rotate-ccw"></i> Reset Demo
    </button>
  </div>
</div>

<!-- Floating Presentation Bar (Muncul saat Mode Presentasi aktif) -->
<div id="presentation-toolbar" style="display:none;position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:var(--white);border:2px solid var(--orange);border-radius:30px;box-shadow:0 10px 25px rgba(249,115,22,0.25);padding:8px 20px;z-index:9999;align-items:center;gap:14px">
  <div style="display:flex;align-items:center;gap:6px">
    <span style="width:8px;height:8px;border-radius:50%;background:var(--red);animation:pulse 1.5s infinite"></span>
    <span style="font-size:11px;font-weight:700;color:var(--orange-dark);letter-spacing:0.5px">REC / DEMO</span>
  </div>
  <div style="width:1px;height:18px;background:var(--border)"></div>
  <div style="font-size:12.5px;font-weight:600;color:var(--text)" id="pres-step-label">
    Langkah 1/8: Dashboard Utama
  </div>
  <div style="display:flex;align-items:center;gap:6px">
    <button class="btn btn-secondary btn-sm" style="padding:4px 10px;font-size:11.5px" onclick="presPrevStep()" id="pres-btn-prev">
      <i data-lucide="chevron-left"></i> Prev
    </button>
    <button class="btn btn-primary btn-sm" style="padding:4px 12px;font-size:11.5px" onclick="presNextStep()" id="pres-btn-next">
      Next <i data-lucide="chevron-right"></i>
    </button>
    <button class="btn btn-danger btn-sm" style="padding:4px 8px;font-size:11px" onclick="togglePresentasiMode()" title="Keluar Mode Presentasi">
      <i data-lucide="x"></i> Keluar
    </button>
  </div>
</div>

<!-- Modal Reset Konfirmasi -->
<div class="modal-overlay" id="modal-reset">
  <div class="modal-box" style="max-width:380px">
    <div class="modal-header">
      <span class="modal-title">Reset Data Simulasi?</span>
      <button class="icon-btn" onclick="closeModal('modal-reset')"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <p style="font-size:13.5px;color:var(--text-muted)">
        Seluruh perubahan data simulasi akan dikembalikan ke kondisi awal. Tindakan ini tidak dapat dibatalkan.
      </p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-reset')">Batal</button>
      <button class="btn btn-danger" onclick="SIGAPSimulator.resetDemo()">Reset Sekarang</button>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="/sigap-protect/assets/js/demo-data.js"></script>
<script src="/sigap-protect/assets/js/demo-state.js"></script>
<script src="/sigap-protect/assets/js/simulator.js"></script>
<script src="/sigap-protect/assets/js/cctv-manager.js"></script>
<script src="/sigap-protect/assets/js/app.js"></script>

<script>
// Inisialisasi icons Lucide
document.addEventListener('DOMContentLoaded', function() {
  if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>
</body>
</html>
