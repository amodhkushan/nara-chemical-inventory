<?php
// Entry shim: /apps/inventory/index.php -> the app shell (same behaviour as the LIMS root index.php)
require_once __DIR__ . '/Config/paths.php';
\Nara\Core\SessionManager::start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ' . \Nara\Core\Systems::loginUrl());
    exit;
}
$page = rawurlencode($_GET['page'] ?? 'dashboard');
header('Location: ' . INVENTORY_ENTRY_URL . '?page=' . $page);
exit;
