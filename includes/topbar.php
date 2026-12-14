<?php
// includes/topbar.php
$pageTitle = $pageTitle ?? 'Dashboard';
$pageTitles = [
  'dashboard' => ['title'=>'Dashboard','sub'=>'Ringkasan keselamatan pekerja'],
  'pekerja'   => ['title'=>'Data Pekerja','sub'=>'Kelola data pekerja terdaftar'],
  'gelang'    => ['title'=>'Monitoring Gelang PROTECT','sub'=>'Status & presensi gelang PROTECT'],
  'cctv'      => ['title'=>'CCTV & Deteksi APD','sub'=>'Pemantauan visual & deteksi AI kamera'],
  'insiden'   => ['title'=>'Peringatan & Insiden','sub'=>'Daftar kejadian dan tindakan'],
  'riwayat'   => ['title'=>'Riwayat Aktivitas','sub'=>'Log seluruh aktivitas sistem'],
  'pengaturan'=> ['title'=>'Pengaturan','sub'=>'Profil pengawas & status integrasi sistem'],
];
$pt = $pageTitles[$page ?? 'dashboard'] ?? ['title'=>'Dashboard','sub'=>''];
?>
<header class="topbar">
  <!-- Mobile Menu Toggle -->
  <button class="icon-btn" onclick="openMobileSidebar()" title="Menu" style="display:none" id="mobile-menu-btn">
    <i data-lucide="menu"></i>
  </button>

  <div class="topbar-title">
    <h1><?= $pt['title'] ?></h1>
    <?php if ($pt['sub']): ?>
    <div class="breadcrumb"><?= $pt['sub'] ?></div>
    <?php endif; ?>
  </div>

  <div class="topbar-actions">
    <!-- Clock -->
    <div class="topbar-time">
      <i data-lucide="clock" style="width:13px;height:13px"></i>
      <span id="topbar-clock">--:--:--</span>
      <span id="topbar-date" style="color:#A37A6A;font-size:11px"></span>
    </div>

    <!-- Demo Badge -->
    <div class="demo-badge">MODE DEMO</div>

    <!-- Demo Panel Toggle -->
    <button class="btn btn-secondary btn-sm" onclick="toggleDemoPanel()" title="Panel Simulasi">
      <i data-lucide="play-circle"></i>
      <span>Simulasi</span>
    </button>

    <!-- Notifikasi -->
    <div style="position:relative">
      <button class="icon-btn" id="notif-btn" onclick="toggleNotifDropdown()" title="Notifikasi">
        <i data-lucide="bell"></i>
        <span class="notif-badge" id="notif-badge" style="display:none">0</span>
      </button>
      <div class="notif-dropdown" id="notif-dropdown">
        <div class="notif-header">
          <span class="notif-title">Notifikasi</span>
          <button class="btn btn-sm" onclick="tandaiSemuaDibaca()" style="font-size:11px;padding:3px 8px">Tandai Dibaca</button>
        </div>
        <div class="notif-list" id="notif-list">
          <div class="empty-state" style="padding:20px">
            <p style="font-size:12px">Tidak ada notifikasi</p>
          </div>
        </div>
        <div class="notif-footer">
          <a href="/sigap-protect/pages/insiden.php" style="font-size:12px;color:var(--orange);font-weight:600">Lihat Semua Insiden</a>
        </div>
      </div>
    </div>
  </div>
</header>
