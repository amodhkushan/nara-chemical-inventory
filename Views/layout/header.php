<?php
$pageTitle = $pageTitle ?? 'Chemical Inventory';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · Chemical Inventory</title>

<link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('dashboard.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('inventory.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('sidebar.css')) ?>" rel="stylesheet">
<script>try { if (localStorage.getItem('inv.sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed'); } catch (e) {}</script>
</head>
<body>

<div class="d-flex" id="wrapper">
  <?php require APP_ROOT . '/Views/layout/sidebar.php'; ?>

  <div id="page-content-wrapper" class="flex-grow-1">
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-2">
        <button class="btn-icon d-lg-none" id="sidebarToggle" type="button" aria-label="Open menu"><i class="bi bi-list" style="font-size: 1.5rem;"></i></button>
        <button class="btn-icon d-none d-lg-inline-block" id="sidebarToggleDesktop" type="button" aria-label="Toggle sidebar"><i class="bi bi-layout-sidebar-inset" style="font-size: 1.25rem;"></i></button>
        <h1 class="app-topbar-title d-none d-sm-block"><?= e($pageTitle) ?></h1>
      </div>
      <div class="app-lab d-none d-md-block">
        <strong>Chemistry Laboratory</strong>
        <span>Chemical Inventory System</span>
      </div>
    </header>

<main class="dashboard-container">
  <div class="dashboard-content-wrapper">
    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($f['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endforeach; ?>
