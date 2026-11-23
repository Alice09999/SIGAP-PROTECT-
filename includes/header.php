<?php
// includes/header.php
$page = $page ?? 'dashboard';
$titles = [
  'dashboard' => 'Dashboard',
  'pekerja' => 'Data Pekerja',
  'gelang' => 'Absensi & Gelang',
  'cctv' => 'CCTV & APD',
  'insiden' => 'Peringatan & Insiden',
  'riwayat' => 'Riwayat Aktivitas',
  'pengaturan' => 'Pengaturan',
];
$pageTitle = $titles[$page] ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?> — SIGAP PROTECT</title>
  <meta name="description" content="Dashboard Pemantauan Keselamatan Pekerja — SIGAP PROTECT">
  
  <!-- Favicon Logo -->
  <link rel="icon" type="image/png" href="/sigap-protect/assets/images/logo.png">
  <link rel="apple-touch-icon" href="/sigap-protect/assets/images/logo.png">
  
  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- CSS -->
  <link rel="stylesheet" href="/sigap-protect/assets/css/style.css">
  <link rel="stylesheet" href="/sigap-protect/assets/css/responsive.css">
  
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="<?= $page ?>-page">

<div id="toast-container"></div>
<div id="sidebar-backdrop" class="sidebar-backdrop" onclick="closeMobileSidebar()"></div>
