<?php
// includes/sidebar.php
$page = $page ?? 'dashboard';
$menuItems = [
  'dashboard' => ['icon' => 'layout-dashboard', 'label' => 'Dashboard'],
  'pekerja'   => ['icon' => 'users', 'label' => 'Pekerja'],
  'gelang'    => ['icon' => 'watch', 'label' => 'Absensi & Gelang'],
  'cctv'      => ['icon' => 'video', 'label' => 'CCTV'],
  'insiden'   => ['icon' => 'alert-triangle', 'label' => 'Insiden'],
  'riwayat'   => ['icon' => 'history', 'label' => 'Riwayat'],
  'pengaturan'=> ['icon' => 'settings', 'label' => 'Pengaturan'],
];
?>
<aside class="sidebar" id="sidebar">
  <!-- Brand -->
  <a href="/sigap-protect/pages/dashboard.php" class="sidebar-brand" style="text-decoration:none">
    <div class="sidebar-logo">
      <img src="/sigap-protect/assets/images/logo.png" alt="SIGAP PROTECT" style="width:100%;height:100%;object-fit:contain">
    </div>
    <div class="sidebar-brand-text">
      <div class="sidebar-brand-name">SIGAP PROTECT</div>
      <div class="sidebar-brand-sub">Safety Dashboard</div>
    </div>
  </a>

  <!-- Nav -->
  <nav class="sidebar-nav">
    <div class="nav-label">Menu Utama</div>
    <?php foreach ($menuItems as $key => $item): ?>
    <a href="/sigap-protect/pages/<?= $key ?>.php"
       class="nav-item <?= $page === $key ? 'active' : '' ?>"
       data-tooltip="<?= $item['label'] ?>">
      <span class="nav-icon">
        <i data-lucide="<?= $item['icon'] ?>"></i>
      </span>
      <span class="nav-text"><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <!-- Footer -->
  <div class="sidebar-footer">
    <div class="sidebar-toggle" onclick="toggleSidebar()" title="Perkecil/Perbesar Sidebar">
      <svg id="toggle-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/>
      </svg>
      <span class="nav-text">Perkecil</span>
    </div>
  </div>
</aside>
