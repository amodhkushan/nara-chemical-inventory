<?php

/**
 * Header Section
 * Chemical Inventory
 * 
 * Display user info from session ($currentUser from auth.php)
 */

// Safety check: Ensure user variables exist
if (!isset($currentUser) || !isset($userInitials)) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $currentUser = $currentUser ?? [
        'fullname' => $_SESSION['fullname'] ?? 'User',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? 'Guest'
    ];
    if (!isset($userInitials)) {
        $names = explode(' ', trim($currentUser['fullname']));
        $userInitials = strtoupper(substr($names[0], 0, 1)) . (isset($names[1]) ? strtoupper(substr($names[1], 0, 1)) : '');
    }
}

// Get page title based on current page
$pageTitles = [
    'dashboard' => 'Chemical Inventory',
    'chemical-details' => 'Chemical Details',
    'chemical-edit' => 'Edit Chemical',
    'receive' => 'Receive Chemical',
    'usage' => 'Record Usage',
    'reports' => 'Reports',
    'categories' => 'Chemical Categories',
    'suppliers' => 'Suppliers'
];

$currentPage = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$pageTitle = isset($pageTitles[$currentPage]) ? $pageTitles[$currentPage] : 'Chemical Inventory';

// $currentUser array is available from auth.php:
// - user_id, fullname, username, email, role
// $userInitials is also available from auth.php
?>

<header class="bg-white shadow-sm border-bottom">
    <div class="d-flex align-items-center justify-content-between px-3 px-md-4 py-3">
        <div class="d-flex align-items-center gap-3">
            <!-- Mobile Menu Toggle -->
            <button class="btn btn-link text-secondary p-0 d-lg-none" id="sidebarToggle" type="button">
                <i class="bi bi-list" style="font-size: 1.5rem;"></i>
            </button>

            <!-- Desktop Sidebar Toggle -->
            <button class="btn btn-link text-secondary p-0 d-none d-lg-block" id="sidebarToggleDesktop" type="button">
                <i class="bi bi-layout-sidebar-inset" style="font-size: 1.25rem;"></i>
            </button>

            <h2 class="h4 mb-0 fw-bold text-gray-800 d-none d-sm-block"><?php echo htmlspecialchars($pageTitle); ?></h2>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Lab Info -->
            <div>
                <img src="/apps/inventory/public/images/nara-logo.png" alt="NARA Logo" style="height: 50px;">
            </div>
            <div class="text-end d-none d-md-block">
                <p class="mb-0 small text-secondary">National Aquatic Resources</p>
                <p class="mb-0 text-muted" style="font-size: 0.75rem;">Research & Development Agency</p>
            </div>

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none p-0" type="button" id="userDropdown" data-bs-toggle="dropdown">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-semibold" style="width: 40px; height: 40px;">
                            <?php echo htmlspecialchars($userInitials); ?>
                        </div>
                        <div class="text-start d-none d-md-block">
                            <!-- <p class="mb-0 small fw-semibold text-dark"><?php echo htmlspecialchars($currentUser['fullname']); ?></p> -->
                            <!-- <p class="mb-0 text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($currentUser['role']); ?></p> -->
                        </div>
                        <i class="bi bi-chevron-down text-secondary d-none d-md-block"></i>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li class="px-3 py-2 border-bottom">
                        <p class="mb-0 small fw-semibold"><?php echo htmlspecialchars($currentUser['fullname']); ?></p>
                        <p class="mb-0 text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                    </li>
                    <!-- <li><a class="dropdown-item" href="index.php?page=profile"><i class="bi bi-person me-2"></i>My Profile</a></li> -->
                    <!-- <li><a class="dropdown-item" href="index.php?page=settings"><i class="bi bi-gear me-2"></i>Settings</a></li> -->
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <form method="POST" action="<?php echo htmlspecialchars(\Nara\Core\Systems::authBaseUrl() . '/logout'); ?>" class="dropdown-item p-0 m-0" style="cursor: pointer;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" class="dropdown-item text-danger py-2 px-3" style="background: none; border: none; width: 100%; text-align: left;">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>