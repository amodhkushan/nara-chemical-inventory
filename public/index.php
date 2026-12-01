<?php

/**
 * Main Index File
 * Chemical Inventory (Chemistry Laboratory)
 *
 * Entry point for the application with authentication and access control.
 * Same shell as the LIMS: /inventory?page=<id>
 */

require_once dirname(__DIR__) . '/Config/paths.php';

// Composer autoloader (platform)
if (file_exists(VENDOR_AUTOLOAD)) {
    require_once VENDOR_AUTOLOAD;
}

// Global error handler — catch uncaught exceptions & fatal errors
if (defined('ERROR_HANDLER_FILE') && file_exists(ERROR_HANDLER_FILE)) {
    require_once ERROR_HANDLER_FILE;
    \Nara\Core\registerErrorHandler();
}

use Nara\Core\Database;
use Nara\Core\SecurityHeaders;

// Security headers
SecurityHeaders::send();

//  INCLUDE AUTHENTICATION CHECK FIRST
require_once INVENTORY_MIDDLEWARE . '/auth.php';

//  ACTIVE-SYSTEM GUARD
// This shell is the Chemical Inventory system ('inventory'). Send users to the system they actually selected.
$activeSystem = $_SESSION['active_system'] ?? null;
if ($activeSystem !== INVENTORY_SYSTEM_ID) {
    if ($activeSystem !== null && \Nara\Core\Systems::get($activeSystem) !== null) {
        header('Location: ' . \Nara\Core\Systems::entryUrl($activeSystem));
    } else {
        header('Location: ' . \Nara\Core\Systems::authBaseUrl() . '/system-select');
    }
    exit;
}

// INCLUDE ACCESS CONTROL (Page-level protection)
require_once INVENTORY_MIDDLEWARE . '/access-control.php';

// Database connection
require_once INVENTORY_CONFIG . '/Database.php';
$db = new Database();
$conn = $db->connect();

// Prepare user data for sidebar
$user = [
    'name' => $_SESSION['fullname'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'role' => $_SESSION['role'] ?? '',
    'initials' => $userInitials
];

// Get current page from URL parameter
$page = inventoryQueryString('page', 'dashboard');

// Show access denied message if redirected
$showAccessDenied = isset($_SESSION['access_denied']) && $_SESSION['access_denied'] === true;
if ($showAccessDenied) {
    $deniedPage = $_SESSION['access_denied_page'] ?? 'that page';
    unset($_SESSION['access_denied']);
    unset($_SESSION['access_denied_page']);
}

// Map "page" IDs to actual file names in Views/
$pageMap = [
    'dashboard' => 'dashboard-page.php',
    'chemical-details' => 'chemical-details.php',
    'chemical-edit' => 'chemical-edit.php',
    'receive' => 'receive-chemical.php',
    'usage' => 'record-usage.php',
    'reports' => 'reports.php',
    'categories' => 'manage-categories.php',
    'suppliers' => 'manage-suppliers.php'
];

// Which sidebar entry stays highlighted for pages that are reached from another page
$navParent = ['chemical-details' => 'dashboard', 'chemical-edit' => 'dashboard'];
$navPage = $navParent[$page] ?? $page;

// Resolve the file path safely
$pageFile = INVENTORY_VIEWS . '/' . ($pageMap[$page] ?? 'dashboard-page.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NARA Chemical Inventory</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/apps/inventory/public/images/nara-logo.png">

    <!-- Bootstrap CSS -->
    <link href="/public/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/vendor/choices/choices.min.css" />

    <!-- Icons (vendored) -->
    <link rel="stylesheet" href="/public/vendor/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="/public/vendor/fontawesome/css/all.min.css">

    <!-- Poppins (vendored by the platform, same as the LIMS pages) -->
    <link rel="stylesheet" href="/public/vendor/fonts/poppins.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/apps/inventory/public/assets/css/style.css">
    <link rel="stylesheet" href="/apps/inventory/public/assets/css/header.css">
    <link rel="stylesheet" href="/apps/inventory/public/assets/css/sidebar.css">
    <link rel="stylesheet" href="/apps/inventory/public/assets/css/dashboard.css">
    <link rel="stylesheet" href="/apps/inventory/public/assets/css/inventory.css">

    <?php if (isset($_GET['from'])): ?>
        <script nonce="<?= SecurityHeaders::nonce() ?>">
            if (window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('from');
                window.history.replaceState({
                    path: url.toString()
                }, '', url.toString());
            }
        </script>
    <?php endif; ?>
</head>

<body>
    <script nonce="<?= SecurityHeaders::nonce() ?>">
        // Restore the sidebar state the user chose with the collapse button, before the first paint (no flicker).
        try { if (window.innerWidth >= 992 && localStorage.getItem('sidebarCollapsed') === 'true') document.body.classList.add('sidebar-collapsed'); } catch (e) {}
    </script>
    <?php include INVENTORY_VIEWS . '/loader.php'; ?>

    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <?php include INVENTORY_VIEWS . '/sidebar.php'; ?>

        <!-- Page Content -->
        <div id="page-content-wrapper" class="flex-grow-1">
            <!-- Header -->
            <?php include INVENTORY_VIEWS . '/header-section.php'; ?>

            <!-- Main Content -->
            <main class="p-3 p-md-4 bg-light" style="min-height: calc(100vh - 70px);">
                <div class="container-fluid">
                    <?php if ($showAccessDenied): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Access Denied!</strong> You don't have permission to access <strong><?php echo htmlspecialchars($deniedPage); ?></strong>.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <script nonce="<?= SecurityHeaders::nonce() ?>">
                    window.escapeHtml = function(text) {
                        var d = document.createElement("div");
                        d.textContent = text == null ? "" : text;
                        return d.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;");
                    };
                    </script>
                    <?php
                    if (file_exists($pageFile)) {
                        include $pageFile;
                    } else {
                        echo "<div class='alert alert-danger'>
                                <h4><i class='fas fa-exclamation-triangle'></i> Page Not Found</h4>
                                <p>The requested page could not be found.</p>
                              </div>";
                    }
                    ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="/public/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="/public/vendor/choices/choices.min.js"></script>
    <script src="/apps/inventory/public/assets/js/script.js"></script>
    <script src="/apps/inventory/public/assets/js/load.js"></script>
</body>

</html>
